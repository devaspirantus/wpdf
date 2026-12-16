<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>عرض تقديمي — منصّة اختبار العمّالة</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  :root {
    --green: #004328;
    --navy: #101b30;
    --accent: #d5e0f8;
    --bg-soft: #f4f8f6;
    --ink: #191c1e;
    --muted: #52605a;
    --line: #c9d4cd;
  }
  body { font-family: 'IBM Plex Sans Arabic', 'Segoe UI', Tahoma, Arial, sans-serif; background: #20262e; }
  .deck { display: flex; flex-direction: column; align-items: center; gap: 24px; padding: 24px 0; }
  .slide {
    position: relative;
    width: 1280px; height: 720px;
    background: #ffffff;
    border-radius: 6px;
    overflow: hidden;
    box-shadow: 0 8px 30px rgba(0,0,0,.35);
    color: var(--ink);
    direction: rtl;
  }
  .slide-head {
    position: absolute; top: 0; right: 0; left: 0; height: 78px;
    background: var(--green);
    display: flex; align-items: center; justify-content: space-between;
    padding: 0 48px;
  }
  .slide-head h2 { color: #fff; font-size: 27px; font-weight: 700; }
  .slide-head .kicker { color: var(--accent); font-size: 14px; font-weight: 600; letter-spacing: .3px; }
  .slide-body { position: absolute; top: 78px; right: 0; left: 0; bottom: 52px; padding: 34px 48px 0; }
  .slide-foot {
    position: absolute; bottom: 0; right: 0; left: 0; height: 52px;
    border-top: 1px solid var(--line);
    display: flex; align-items: center; justify-content: space-between;
    padding: 0 48px; font-size: 13px; color: var(--muted);
  }
  .pagenum { font-weight: 700; color: var(--green); }
  h1.big { font-size: 54px; font-weight: 800; color: var(--navy); line-height: 1.25; }
  .sub { font-size: 20px; color: var(--muted); line-height: 1.7; }
  .card {
    background: var(--bg-soft);
    border: 1px solid var(--line);
    border-right: 4px solid var(--green);
    border-radius: 8px;
    padding: 18px 20px;
  }
  .card h3 { font-size: 18px; color: var(--green); margin-bottom: 8px; }
  .card p, .card li { font-size: 15.5px; line-height: 1.75; color: var(--ink); }
  ul.feat { padding-right: 20px; }
  ul.feat li { margin-bottom: 10px; }
  .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 22px; }
  .grid3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 18px; }
  .stat { text-align: center; padding: 20px 12px; }
  .stat .num { font-size: 40px; font-weight: 800; color: var(--green); }
  .stat .lbl { font-size: 15px; color: var(--muted); margin-top: 6px; line-height: 1.5; }
  .chip {
    display: inline-block; background: var(--accent); color: var(--navy);
    font-size: 13.5px; font-weight: 700; padding: 4px 14px; border-radius: 20px;
  }
  .flow { display: flex; align-items: stretch; gap: 0; margin-top: 8px; }
  .flow .step {
    flex: 1; background: var(--green); color: #fff; text-align: center;
    padding: 18px 10px; border-radius: 8px; position: relative;
  }
  .flow .step small { display: block; font-size: 12.5px; color: var(--accent); margin-top: 4px; }
  .flow .step b { font-size: 17px; }
  .flow .arr { display: flex; align-items: center; padding: 0 8px; color: var(--green); font-size: 26px; font-weight: 700; }
  table.demo { width: 100%; border-collapse: collapse; }
  table.demo th { background: var(--navy); color: #fff; font-size: 14px; padding: 9px 12px; text-align: right; }
  table.demo td { font-size: 14px; padding: 8px 12px; border-bottom: 1px solid var(--line); }
  .tag-green { background: #e3efe8; color: #00603a; font-weight: 700; font-size: 12.5px; padding: 2px 10px; border-radius: 12px; white-space: nowrap; }
  .tag-amber { background: #fdf3e2; color: #8a5a12; font-weight: 700; font-size: 12.5px; padding: 2px 10px; border-radius: 12px; white-space: nowrap; }
  .cover {
    position: absolute; inset: 0;
    background: linear-gradient(135deg, var(--green) 0%, #00301d 55%, var(--navy) 100%);
    color: #fff;
    display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; padding: 60px;
  }
  .cover .org { font-size: 17px; color: var(--accent); border: 1px solid rgba(255,255,255,.35); padding: 6px 22px; border-radius: 30px; margin-bottom: 34px; }
  .cover h1 { font-size: 64px; font-weight: 800; line-height: 1.3; }
  .cover .tag { font-size: 22px; color: #cfe3d8; margin-top: 22px; line-height: 1.8; }
  .cover .meta { position: absolute; bottom: 44px; font-size: 15px; color: #9fc4b2; }
  .mini-nav { position: fixed; bottom: 18px; left: 18px; z-index: 50; display: flex; gap: 8px; }
  .mini-nav button {
    background: #fff; border: 1px solid var(--line); border-radius: 8px;
    padding: 8px 14px; font-size: 14px; font-weight: 700; color: var(--green); cursor: pointer;
    font-family: inherit;
  }
  .mini-nav button:hover { background: var(--bg-soft); }
  .hint { position: fixed; bottom: 24px; right: 20px; color: #8a95a5; font-size: 13px; z-index: 50; }
  @media print {
    body { background: #fff; }
    .deck { display: block; padding: 0; gap: 0; }
    .slide { box-shadow: none; border-radius: 0; margin: 0; width: 338.4mm; height: 190.2mm; page-break-after: always; }
    .slide:last-child { page-break-after: auto; }
    .mini-nav, .hint { display: none !important; }
    @page { size: 338.6mm 190.4mm; margin: 0; }
  }
</style>
</head>
<body>
<div class="deck">

<!-- ============ 0 | الغلاف ============ -->
<section class="slide">
  <div class="cover">
    <div class="org">{{ config('wpdf.center_name') }}</div>
    <h1>منصّة اختبار العمّالة</h1>
    <div class="tag">تحويل اعتماد التوظيف من ورق إلى رحلة رقمية كاملة<br>أربع محطات &nbsp;·&nbsp; ملف PDF واحد لكل عامل &nbsp;·&nbsp; تسليم فوري للإدارة</div>
    <div class="meta">عرض تقديمي لأصحاب المصلحة — ديسمبر 2026 — النسخة التجريبية (MVP)</div>
  </div>
</section>

<!-- ============ 1 | المشكلة ============ -->
<section class="slide">
  <div class="slide-head"><h2>المشكلة التي نحلّها</h2><span class="kicker">لماذا نحتاج النظام؟</span></div>
  <div class="slide-body">
    <div class="grid3">
      <div class="card">
        <h3>ضياع المستندات</h3>
        <p>الصور (العامل، الجواز، التذكرة) ونتائج الاختبارات تتجمّع أكوامًا ورقية أو مبعثرة، فيضيع بعضها فلا يُدفع ملف كامل للإدارة.</p>
      </div>
      <div class="card">
        <h3>نقص وعدم اكتمال</h3>
        <p>لا يوجد ضامن أن كل محطة استوفت مستنداتها قبل تمرير الملف فنيًا — فيتحرك ملف ناقص ولا يعود إلا بعد أيام.</p>
      </div>
      <div class="card">
        <h3>تأخير في الاعتماد</h3>
        <p>غياب التتبع الفوري يبطئ سير الملف عبر المحطات، فيطول زمن انتظار العامل لإقرار الاعتماد.</p>
      </div>
    </div>
    <p class="sub" style="margin-top: 26px; text-align: center;">
      <b>السؤال:</b> كيف نضمن أن <b>كل عامل</b> يخرج منه ملف كامل، موقَّع، ومرفوع — دون ورق وضياع؟
    </p>
  </div>
  <div class="slide-foot"><span>منصّة اختبار العمّالة</span><span class="pagenum">٢</span></div>
</section>

<!-- ============ 2 | الحل ============ -->
<section class="slide">
  <div class="slide-head"><h2>الحل: رحلة رقمية من محطة إلى محطة</h2><span class="kicker">التحول</span></div>
  <div class="slide-body">
    <p class="sub" style="margin-bottom: 18px;">التطبيق يحوّل الاختبار من «أكياس مستندات» إلى <b>مسار إلكتروني إلزامي</b> بين أربع محطات — كل محطة تصوّر وتوقّع وتُقيَّم، والنظام لا يسمح بالمرور قبل الاكتمال.</p>
    <div class="flow">
      <div class="step"><b>الاستقبال</b><small>الحساب + المستندات الثلاث</small></div>
      <div class="arr">←</div>
      <div class="step"><b>المختبر النظري</b><small>صوّر النظري</small></div>
      <div class="arr">←</div>
      <div class="step"><b>المختبر العملي</b><small>اختبار + تقييم + توقيعان</small></div>
      <div class="arr">←</div>
      <div class="step" style="background: var(--navy);"><b>مراجعة البيانات</b><small>مراجعة + ملف PDF نهائي</small></div>
    </div>
    <div class="grid3" style="margin-top: 30px;">
      <div class="card stat"><div class="num">1</div><div class="lbl">ملف PDF لكل عامل<br>يُسلَّم للإدارة</div></div>
      <div class="card stat"><div class="num">4</div><div class="lbl">محطات بدور واضح<br>للموظف على كل محطة</div></div>
      <div class="card stat"><div class="num">0</div><div class="lbl">مستند يضيع — كل صورة<br>مرتبطة برقم التذكرة</div></div>
    </div>
  </div>
  <div class="slide-foot"><span>منصّة اختبار العمّالة</span><span class="pagenum">٣</span></div>
</section>

<!-- ============ 3 | نظرة عامة: 4 محطات ============ -->
<section class="slide">
  <div class="slide-head"><h2>مسار العامل عبر المحطات الأربع</h2><span class="kicker">كيف تمرّ الحالات؟</span></div>
  <div class="slide-body">
    <table class="demo">
      <tr><th style="width: 110px;">المحطة</th><th>ما يتم فيه</th><th style="width: 150px;">المخرج</th></tr>
      <tr><td><b>① الاستقبال</b></td><td>إنشاء الملف: الاسم، الجواز، رقم التذكرة، الفرع، المهنة + التقاط <b>3 صور</b>: صورة العامل، الجواز، التذكرة</td><td><span class="tag-green">ملف مستوفٍ</span></td></tr>
      <tr><td><b>② المختبر النظري</b></td><td>التقاط صورة الاختبار النظري — يُفعَّل تلقائيًا إذا كانت المهنة تتطلبه</td><td><span class="tag-amber">المحطة التالية</span></td></tr>
      <tr><td><b>③ المختبر العملي</b></td><td>صورة الاختبار العملي + نموذج التقييم (13 معيارًا ثابتًا من 0 إلى 5) + <b>توقيعان</b> يقفلان النموذج</td><td><span class="tag-amber">النموذج مقفول</span></td></tr>
      <tr><td><b>④ مراجعة البيانات</b></td><td>عرض الملف كاملًا ومطابقة المستندات + توليد الملف النهائي</td><td><span class="tag-green">PDF للإدارة</span></td></tr>
    </table>
    <p class="sub" style="margin-top: 20px;">
      <b>قفل الانتقال:</b> الزر للمحطة التالية يبقى معطّلًا حتى اكتمال كل الحقول والصور — والتحقق نهائي على الخادم، فلا يمرّ ملف ناقص أبدًا.
      إن رُجِع ملف لمحطة سابقة تظهر في «المَرجعة» في رأس قوائمها. المحطتان الأوسطان تُفعَّلتان حسب المهنة تلقائيًا.
    </p>
  </div>
  <div class="slide-foot"><span>منصّة اختبار العمّالة</span><span class="pagenum">٤</span></div>
</section>

<!-- ============ 4 | الأدوار والصلاحيات ============ -->
<section class="slide">
  <div class="slide-head"><h2>خمس أدوار — كل مستخدم يرى محطته فقط</h2><span class="kicker">الصلاحيات</span></div>
  <div class="slide-body">
    <table class="demo">
      <tr><th style="width: 130px;">الدور</th><th>ما يراه ويفعله</th></tr>
      <tr><td><b>الاستقبال</b></td><td>بطاقة إنشاء ملف جديد + «حالات العمال» (حالاته فقط) + «ملفات مَرجعة» مع ملاحظة الإرجاع</td></tr>
      <tr><td><b>المعمل النظري</b></td><td>قائمتا طلباته (قاعد المعالجة / المُرجع أولًا) مع صورة النظري فقط</td></tr>
      <tr><td><b>المعمل العملي</b></td><td>قائمتا طلباته + صورة العملي + نموذج التقييم بالدرجات والتوقيعان + بطاقات المهام المرجعية</td></tr>
      <tr><td><b>رفع البيانات</b></td><td>«الحالات قيد المراجعة» + «ملفات PDF المولّدة» (تحميل/طباعة) + إرجاع الملف لأي محطة بملاحظة</td></tr>
      <tr><td><b>الإدارة</b></td><td>الإشراف الكامل: المستخدمون والأدوار، الفروع، المهن، نماذج التقييم، بطاقات المهام</td></tr>
    </table>
    <div class="card" style="margin-top: 22px; border-right-color: #c9821a; background: #fdf8f0;">
      <h3 style="color: #8a5a12;">حماية الوصول في كل شاشة</h3>
      <p>كل محطة تفتح بعد تحقق صارم من دور المستخدم: أي محاولة دخول محطة لا تعود لدوره تتوقف فورًا برسالة
      <b>«غير المصرح لك بالدخول لهذه المحطة»</b>. الصور الشخصية محفوظة في تخزين خاص لا يفتح إلا عبر مسار محمي بالدور — ولا يُحذف أي ملف في هذه النسخة.</p>
    </div>
  </div>
  <div class="slide-foot"><span>منصّة اختبار العمّالة</span><span class="pagenum">٥</span></div>
</section>

<!-- ============ 5 | شاشات: لوحة الاستقبال ============ -->
<section class="slide">
  <div class="slide-head"><h2>شاشات عملية (1/4): الاستقبال</h2><span class="kicker">جولة في النظام</span></div>
  <div class="slide-body">
    <p class="sub" style="margin-bottom: 14px;">من هنا يبدأ كل ملف عامل:</p>
    <div class="grid2">
      <div class="card">
        <h3>إنشاء ملف عامل جديد</h3>
        <ul class="feat" style="list-style: disc;">
          <li>حقول: الاسم، الفرع، المهنة، رقم الجواز، رقم التذكرة (+ زر «مسح» لرقم التذكرة)
          </li>
          <li>شارات المحطات المطلوبة تظهر تلقائيًا حسب المهنة</li>
          <li><b>رقم التذكرة فريد</b> — يُرفض أي تكرار برسالة عربية واضحة</li>
        </ul>
      </div>
      <div class="card">
        <h3>إدارة حالات الاستقبال</h3>
        <ul class="feat" style="list-style: disc;">
          <li>جدول «حالات العمال» (حالاته فقط) مع شارة <b>الإجراء التالي</b>: التقاط المستندات ← الإرسال للمراجعة</li>
          <li>خانة <b>متطلبات استكمال المحطة</b> + زر «المحطة التالية» (معطّل حتى الاكتمال)</li>
          <li>البطاقات المَرجعة أولًا مع ملاحظة السبّب وزر «إرجاع لرفع البيانات»</li>
        </ul>
      </div>
    </div>
    <p class="sub" style="margin-top: 16px;">التقاط الصور: <b>كاميرا الموبايل</b> أو «رفع من الجهاز» كلاهما متاحان — والصور تُفحص على الخادم (JPG/PNG، 5 ميجا كحد أقصى).</p>
  </div>
  <div class="slide-foot"><span>منصّة اختبار العمّالة</span><span class="pagenum">٦</span></div>
</section>

<!-- ============ 6 | شاشات: العملي ============ -->
<section class="slide">
  <div class="slide-head"><h2>شاشات عملية (2/4): المختبر العملي</h2><span class="kicker">التقييم والتوقيع</span></div>
  <div class="slide-body">
    <div class="grid2">
      <div class="card">
        <h3>نموذج التقييم (نموذج افتراضي)</h3>
        <p style="line-height: 1.9;">ثلاثة أقسام بمعايير ثابتة (كل معيار <b>0 إلى 5</b>):
        <ul class="feat" style="list-style: disc; margin-top: 8px;">
          <li>تفقد أدوات السلامة الشخصية والإجراءات الوقائية (3 معايير)</li>
          <li>مستوى الإتقان المهني (5 معايير)</li>
          <li>أداء المهام المطلوبة حسب طبيعة المهنة (5 معايير)</li>
        </ul>
        </p>
      </div>
      <div class="card">
        <h3>التوقيعان والإقفال</h3>
        <ul class="feat" style="list-style: disc;">
          <li>توقيع المقيِّم وتوقيع العامل — على الشاشة مباشرة</li>
          <li>بمجرد التوقيعين <b>يُقفل النموذج</b>: لا تعديل نهائيًا</li>
          <li>التصحيح يتم فقط عبر إرجاع الملف من المراجعة (وإذًا يُمسح التوقيعان ويُعادان بعد التصحيح)</li>
          <li>حفظ الدرجات يتم عبر زر «حفظ التقييم»</li>
        </ul>
      </div>
    </div>
    <div style="margin-top: 18px;">
      <span class="chip">بطاقات المهام المرجعية — لكل مهنة: السيناريو، الصعوبة، العدة، الخطوات، نقاط الملاحظة (للمراجع فقط)</span>
    </div>
    <div class="card stat" style="margin-top: 18px; text-align: right;">
      <h3>لماذا التوقيعان؟</h3>
      <p>اعتماد إلكتروني موثَّق يقبله الطرفان (المقيِّم والعامل) — ويُطبعان في نهاية ملف الـPDF.</p>
    </div>
  </div>
  <div class="slide-foot"><span>منصّة اختبار العمّالة</span><span class="pagenum">٧</span></div>
</section>

<!-- ============ 7 | شاشات: المراجعة ============ -->
<section class="slide">
  <div class="slide-head"><h2>شاشات عملية (3/4): مراجعة البيانات و PDF</h2><span class="kicker">الملف النهائي</span></div>
  <div class="slide-body">
    <div class="grid2">
      <div class="card">
        <h3>مراجعة الملف الكامل</h3>
        <ul class="feat" style="list-style: disc;">
          <li>جدول «حالات قيد المراجعة» يُحدَّث تلقائيًا + بحث بالاسم/التذكرة/الجواز</li>
          <li>مطابقة بصرية: <b>صورة العامل مقابل صورة الجواز</b> لتأكيد الهوية</li>
          <li>جميع الصور بجودة عالية (العامل، الجواز، التذكرة، النظري، العملي) + نموذج التقييم الكامل</li>
          <li>إرجاع الملف لأي محطة سابقة بملاحظة نصية</li>
        </ul>
      </div>
      <div class="card" style="border-right-color: var(--navy); background: #f2f5fa;">
        <h3 style="color: var(--navy);">وثيقة الـPDF النهائية</h3>
        <p>المخرج الرسمي الوحيد للمنصة — ملف عربي واحد لكل عامل:</p>
        <ul class="feat" style="list-style: disc; margin-top: 8px;">
          <li><b>صفحة ١:</b> هوية العامل + جدول المستندات والصور (بأوقات التقاطها) + أوقات المرور في المحطات</li>
          <li><b>صفحة ٢:</b> جدول التقييم بقطاعاته ودراجاته + التوقيعان</li>
        </ul>
        <p style="margin-top: 10px;">توليد + تحميل + طباعة — وكل ملف مولَّد يبقى محفوظًا في جدول «ملفات PDF المولَّدة» جاهزًا للاستدعاء.</p>
      </div>
    </div>
    <p class="sub" style="margin-top: 16px;">تذكير: <b>لا درجات قبول أو رفض</b> ولا تقييم إجمالي — الدرجات توثيق فني يوثِّق أداء المهنة فقط.</p>
  </div>
  <div class="slide-foot"><span>منصّة اختبار العمّالة</span><span class="pagenum">٨</span></div>
</section>

<!-- ============ 8 | الأمان والجودة ============ -->
<section class="slide">
  <div class="slide-head"><h2>حماية البيانات والجودة</h2><span class="kicker">لماذا يوثق بها؟</span></div>
  <div class="slide-body">
    <div class="grid3">
      <div class="card">
        <h3>صلاحيات صارمة</h3>
        <p>التحقق من الدور على كل شاشة (403 برسالة عربية عند المخالفة) — ولا يمكن لأحد رؤية بيانات خارج دوره.</p>
      </div>
      <div class="card">
        <h3>صور خاصة</h3>
        <p>صور العاملين والجوازات في تخزين <b>خاص</b> — يُفتح أي مسار صور عام أو مباشرة على الإنترنت: مستحيل.</p>
      </div>
      <div class="card">
        <h3>فحص رفع الصور</h3>
        <p>فحص صارم على الخادم: JPEG/PNG فقط، فك الترميز، حد 5 ميجا، ومطابقة رأس الصورة فعليًا — لا يتسلل ملف خبيث.</p>
      </div>
      <div class="card">
        <h3>قفل التحولات</h3>
        <p>لا يمرّ ملف ناقص: التحقق النهائي على الخادم — لا يُثق بالواجهة وحدها.</p>
      </div>
      <div class="card">
        <h3>توثيق كامل للملف</h3>
        <p>كل صورة مرتبطة برقم التذكرة + وقت التقاطها — وسلسلة المرور في المحطات محفوظة.</p>
      </div>
      <div class="card">
        <h3>تصميم عربي كامل</h3>
        <p>الواجهة والـPDF عربيان بالكامل — واجهة عربية واحدة (حرف تشریف + RTL) كما أُقر في المتطلبات.</p>
      </div>
    </div>
  </div>
  <div class="slide-foot"><span>منصّة اختبار العمّالة</span><span class="pagenum">٩</span></div>
</section>

<!-- ============ 9 | الأداء والنطاق ============ -->
<section class="slide">
  <div class="slide-head"><h2>الأداء والنطاق التشغيلي</h2><span class="kicker">مباني للتوسع</span></div>
  <div class="slide-body">
    <div class="grid3" style="margin-bottom: 24px;">
      <div class="card stat"><div class="num">3</div><div class="lbl">مستندات يلتقطها<br>الاستقبال لكل عامل</div></div>
      <div class="card stat"><div class="num">13</div><div class="lbl">معيار تقييم ثابت<br>في النموذج الافتراضي</div></div>
      <div class="card stat"><div class="num">1000</div><div class="lbl">عامل/يوم هدف<br>تصميمي (حقيقي)</div></div>
    </div>
    <div class="grid2">
      <div class="card">
        <h3>بنية تشغيلية مدموجة</h3>
        <ul class="feat" style="list-style: disc;">
          <li><b>جهاز لكل محطة</b> + سيرفر محلي على الشبكة المحلية (LAN) — لا اتصال بالإنترنت مطلوب</li>
          <li><b>أربع محطات</b> بدور واضح (موظف واحد على الأقل لكل محطة)</li>
        </ul>
      </div>
      <div class="card">
        <h3>جاهز للتوسع</h3>
        <ul class="feat" style="list-style: disc;">
          <li>بنية <b>MVC</b> حديثة (Laravel 13 + Livewire 4) — سهلة الصيانة والتحديث</li>
          <li>الفروع والمهن قابلة للإضافة من شاشة الإدارة دون تدخل تقني</li>
          <li>إعادة اختبار بتذكرة جديدة: التذكرة مفتاح فريد والجواز يربط المحاولات</li>
        </ul>
      </div>
    </div>
  </div>
  <div class="slide-foot"><span>منصّة اختبار العمّالة</span><span class="pagenum">١٠</span></div>
</section>

<!-- ============ 10 | الخاتمة ============ -->
<section class="slide">
  <div class="cover" style="background: linear-gradient(135deg, var(--navy) 0%, #0b1322 55%, var(--green) 100%);">
    <div class="org" style="border-color: rgba(255,255,255,.3);">منصّة اختبار العمّالة</div>
    <h1 style="font-size: 48px;">ملف كامل لكل عامل.<br>دون ورق. دون ضياع.</h1>
    <div class="tag">
      ✅ ملف PDF واحد لكل عامل — جاهز للتسليم للإدارة فورًا<br>
      ✅ تحويل تلقائي محكم بين المحطات — لا يمرّ ناقص<br>
      ✅ توقيع إلكتروني موثِّق لكل عملية تقييم
    </div>
    <div class="meta">{{ config('wpdf.center_name') }} — جاهز للتجربة على الشبكة المحلية (LAN)</div>
  </div>
</section>

</div>
<div class="mini-nav">
  <button onclick="window.print()">طباعة / حفظ PDF</button>
  <button onclick="window.scrollTo({top:0,behavior:'smooth'})">البداية ↑</button>
</div>
<div class="hint">للانتقال استخدم مفتاح المسافة في المتصفح — أو اطبع كل شرائح على A4 أفقية</div>
</body>
</html>
