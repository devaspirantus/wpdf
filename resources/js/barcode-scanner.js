import jsQR from 'jsqr';

const barcodeScanner = () => ({
    stream: null,
    animationFrameId: null,
    scanning: false,
    error: null,

    start() {
        this.error = null;

        if (!navigator.mediaDevices?.getUserMedia) {
            this.error = 'الكاميرا غير متاحة في هذا المتصفح';
            this.scanning = false;

            return;
        }

        const getUserMedia = navigator.mediaDevices.getUserMedia.bind(navigator.mediaDevices);

        getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false })
            .catch(() => getUserMedia({ video: true, audio: false }))
            .then((stream) => {
                this.stream = stream;

                const video = this.$refs.video;
                video.srcObject = stream;

                return video.play();
            })
            .then(() => {
                this.scanning = true;

                const tick = () => {
                    if (!this.scanning) {
                        return;
                    }
                    this.decodeFrame();
                    this.animationFrameId = requestAnimationFrame(tick);
                };
                tick();
            })
            .catch(() => {
                this.scanning = false;
                this.stopStream();
                this.error = 'تعذر الوصول إلى الكاميرا. تأكد من منح الإذن أو استخدم يدويًا';
            });
    },

    stop() {
        this.scanning = false;
        this.stopStream();

        if (this.animationFrameId) {
            cancelAnimationFrame(this.animationFrameId);
            this.animationFrameId = null;
        }
    },

    decodeFrame() {
        const video = this.$refs.video;
        const canvas = this.$refs.canvas;

        if (!video || !canvas || video.videoWidth === 0) {
            return;
        }

        const scaleFactor = Math.min(1, 600 / video.videoWidth);
        const width = Math.floor(video.videoWidth * scaleFactor);
        const height = Math.floor(video.videoHeight * scaleFactor);

        canvas.width = width;
        canvas.height = height;

        const context = canvas.getContext('2d', { willReadFrequently: true });
        context.drawImage(video, 0, 0, width, height);

        const imageData = context.getImageData(0, 0, width, height);
        const result = jsQR(imageData.data, width, height, { inversionAttempts: 'attemptBoth' });

        if (result?.data) {
            this.stop();
            this.$wire.fillTicketNumber(result.data.trim());
            this.$dispatch('close-modal', 'barcode-scanner');
        }
    },

    stopStream() {
        this.stream?.getTracks().forEach((track) => track.stop());
        this.stream = null;

        const video = this.$refs.video;
        if (video) {
            video.srcObject = null;
        }
    },
});

const registerBarcodeScanner = () => {
    window.Alpine?.data('barcodeScanner', barcodeScanner);
};

if (window.Alpine?.data) {
    registerBarcodeScanner();
} else {
    document.addEventListener('alpine:initializing', registerBarcodeScanner, { once: true });
}
