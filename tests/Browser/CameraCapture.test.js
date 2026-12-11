import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { after, before, test } from 'node:test';
import puppeteer from 'puppeteer';

const template = await readFile('resources/views/livewire/camera-capture.blade.php', 'utf8');
let browser;

before(async () => {
    browser = await puppeteer.launch({
        args: process.getuid?.() === 0 ? ['--no-sandbox'] : [],
    });
});

after(async () => {
    await browser?.close();
});

async function openCameraPage(cameraSetup) {
    const page = await browser.newPage();
    page.setDefaultTimeout(5000);
    await page.setContent(template);
    await page.evaluate(cameraSetup);
    await page.addScriptTag({ path: 'vendor/livewire/livewire/dist/livewire.js' });
    await page.evaluate(() => window.Livewire.start());

    return page;
}

test('camera preview starts and can capture and retake a photo', async () => {
    const page = await openCameraPage(() => {
        window.testStreams = [];
        Object.defineProperty(navigator, 'mediaDevices', { configurable: true, value: {
            getUserMedia: async () => {
                const canvas = document.createElement('canvas');
                canvas.width = canvas.height = 32;
                const context = canvas.getContext('2d');
                context.fillStyle = 'white';
                context.fillRect(0, 0, 32, 32);
                const stream = canvas.captureStream(10);
                window.testStreams.push(stream);
                return stream;
            },
        } });
    });

    try {
        await page.waitForFunction(() => {
            const video = document.querySelector('video');
            return video && video.srcObject === window.testStreams[0] && video.readyState >= 2;
        });
        await page.click('button[x-on\\:click="capturePhoto()"]');
        await page.waitForFunction(() => document.querySelector('img[alt="معاينة الصورة"]').getAttribute('src')?.startsWith('data:image/jpeg'));
        assert.equal(await page.evaluate(() => window.testStreams[0].getTracks()[0].readyState), 'ended');

        await page.click('button[x-on\\:click="retake()"]');
        await page.waitForFunction(() => document.querySelector('video')?.srcObject === window.testStreams[1]);
        await page.evaluate(() => document.querySelector('[x-data]').remove());
        await page.waitForFunction(() => window.testStreams[1].getTracks()[0].readyState === 'ended');
    } finally {
        await page.close();
    }
});

test('a stream arriving after the camera component is removed is stopped', async () => {
    const page = await openCameraPage(() => {
        const canvas = document.createElement('canvas');
        window.testStream = canvas.captureStream();
        Object.defineProperty(navigator, 'mediaDevices', { configurable: true, value: {
            getUserMedia: () => new Promise(resolve => { window.resolveCamera = resolve; }),
        } });
    });

    try {
        await page.waitForFunction(() => window.resolveCamera);
        await page.evaluate(() => document.querySelector('[x-data]').remove());
        await page.evaluate(() => window.resolveCamera(window.testStream));
        await page.waitForFunction(() => window.testStream.getTracks()[0].readyState === 'ended');
    } finally {
        await page.close();
    }
});

test('camera preview falls back when the preferred camera is unavailable', async () => {
    const page = await openCameraPage(() => {
        window.cameraAttempts = 0;
        const canvas = document.createElement('canvas');
        window.testStream = canvas.captureStream();
        Object.defineProperty(navigator, 'mediaDevices', { configurable: true, value: {
            getUserMedia: async () => {
                if (++window.cameraAttempts === 1) {
                    throw new DOMException('Unavailable', 'OverconstrainedError');
                }
                return window.testStream;
            },
        } });
    });

    try {
        await page.waitForFunction(() => document.querySelector('video')?.srcObject === window.testStream);
        assert.equal(await page.evaluate(() => window.cameraAttempts), 2);
    } finally {
        await page.close();
    }
});

test('camera permission errors leave the upload option available', async () => {
    const page = await openCameraPage(() => {
        Object.defineProperty(navigator, 'mediaDevices', { configurable: true, value: {
            getUserMedia: async () => { throw new DOMException('Denied', 'NotAllowedError'); },
        } });
    });

    try {
        await page.waitForFunction(() => document.querySelector('[x-text="cameraError"]').textContent.includes('تعذّر الوصول'));
        const uploadButton = await page.$('button[x-on\\:click="$refs.fileInput.click()"]');
        assert.equal(await uploadButton.isVisible(), true);

        await page.evaluate(async () => {
            const canvas = document.createElement('canvas');
            canvas.width = canvas.height = 32;
            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
            const files = new DataTransfer();
            files.items.add(new File([blob], 'upload.png', { type: 'image/png' }));
            const input = document.querySelector('input[type=file]');
            input.files = files.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        await page.waitForFunction(() => document.querySelector('img[alt="معاينة الصورة المرفوعة"]').getAttribute('src')?.startsWith('data:image/jpeg'));
    } finally {
        await page.close();
    }
});
