<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<style>
  @page { margin: 0; }
  * { box-sizing: border-box; }
  body {
    margin: 0;
    font-family: 'IBM Plex Sans Arabic', 'Noto Naskh Arabic', 'Noto Sans Arabic', sans-serif;
    font-size: 11.5px;
    color: #191c1e;
  }
  .page {
    position: relative;
    width: 210mm;
    min-height: 297mm;
    padding: 14mm 15mm 17mm;
    overflow: hidden;
    page-break-after: always;
  }
  .page:last-child { page-break-after: auto; }
<<<<<<< HEAD
  .accreditation-logo {
    position: absolute;
    top: 1.5mm;
    left: 15mm;
    width: 45mm;
    height: 11mm;
    object-fit: cover;
  }
=======
>>>>>>> origin/master
  .brand-bar {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    margin-bottom: 5mm;
  }
  .brand-bar td {
    background: #101b30;
    color: #fff;
    height: 18mm;
    padding: 4mm 6mm;
  }
  .brand-bar td:first-child {
    width: 73%;
    border-right: 3mm solid #004328;
  }
  .brand-title { font-size: 16px; font-weight: 700; line-height: 1.35; }
  .brand-subtitle { margin-top: 1mm; font-size: 9.5px; color: #dce3ee; }
  .brand-meta { text-align: left; direction: rtl; font-size: 9.5px; line-height: 1.8; }
  .section-title {
    display: table;
    width: 100%;
    margin: 0 0 2mm;
  }
  .section-title span {
    display: table-cell;
    vertical-align: middle;
  }
  .section-title .mark {
    width: 9mm;
    height: 9mm;
    border-radius: 50%;
    background: #004328;
    color: #fff;
    text-align: center;
    font-weight: 700;
  }
  .section-title .text {
    padding-right: 3mm;
    font-size: 14px;
    font-weight: 700;
    color: #101b30;
  }
  table.card {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    border: 0.4mm solid #c9cec9;
    border-radius: 3mm;
    overflow: hidden;
    margin-bottom: 3mm;
  }
  table.card tr + tr td { border-top: 0.25mm solid #dfe4df; }
  table.card td {
    height: 10mm;
    padding: 2mm 4mm;
    vertical-align: middle;
  }
  table.card td.label {
    width: 34%;
    background: #f2f4f6;
    color: #404942;
    font-weight: 700;
  }
  table.card td.value {
    background: #fff;
    color: #101b30;
    font-size: 12.5px;
    overflow-wrap: anywhere;
  }
  .timeline {
    width: 100%;
    border-collapse: separate;
    border-spacing: 2mm 1.5mm;
  }
  .timeline td {
    width: 25%;
    border: 0.35mm solid #c9cec9;
    border-top: 1.2mm solid #004328;
    border-radius: 2mm;
    background: #f7f9fb;
    padding: 3mm 3mm;
    vertical-align: top;
  }
  .timeline .step {
    display: block;
    color: #004328;
    font-size: 9.5px;
    font-weight: 700;
  }
  .timeline .time {
    display: block;
    margin-top: 2mm;
    color: #191c1e;
    font-size: 10px;
  }
  .documents {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 3mm;
    margin-top: 3mm;
  }
  .document {
    min-width: 0;
    border: 0.35mm solid #c9cec9;
    border-radius: 2mm;
    overflow: hidden;
  }
  .document-head {
    min-height: 15mm;
    padding: 1.5mm 2mm;
    background: #f2f4f6;
  }
  .document-head h3 { margin: 0; color: #101b30; font-size: 9px; }
  .document-head p { margin: 0.5mm 0 0; color: #404942; font-size: 8px; }
  .image-frame {
    width: 100%;
    height: 45mm;
    background: #f2f4f6;
  }
  .doc-img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
  }
<<<<<<< HEAD
  .evaluation-heading {
    margin: 0 0 3mm;
    color: #191c1e;
    font-size: 15px;
    overflow-wrap: anywhere;
    text-align: center;
    text-decoration: underline;
  }
=======
>>>>>>> origin/master
  .evaluation-card {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
<<<<<<< HEAD
    margin-bottom: 2mm;
  }
  .evaluation-card td {
    width: 34%;
    padding: 1mm 1.5mm;
    overflow-wrap: anywhere;
    vertical-align: top;
  }
  .evaluation-card td.label {
    width: 16%;
    font-weight: 700;
  }
  .scale-legend {
    border: 0.25mm solid #555;
    padding: 1mm 2mm;
    font-size: 8px;
    text-align: center;
  }
  table.criteria {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    margin-top: 1mm;
  }
  table.criteria th, table.criteria td {
    border: 0.25mm solid #555;
    padding: 0.8mm 1mm;
    font-size: 8.5px;
  }
  table.criteria th { font-weight: 700; }
  table.criteria col.number-column,
  table.criteria col.score-column { width: 7mm; }
  table.criteria .number { width: 7mm; text-align: center; }
  table.criteria .score {
    width: 7mm;
    text-align: center;
    vertical-align: middle;
  }
  table.criteria tr.section td {
    background: #f2f2f2;
    font-weight: 700;
    text-align: center;
    font-size: 8.5px;
=======
    border: 0.35mm solid #c9cec9;
  }
  .evaluation-card td {
    width: 32%;
    height: 10mm;
    padding: 2mm 3mm;
    overflow-wrap: anywhere;
  }
  .evaluation-card td.label {
    width: 18%;
    background: #f2f4f6;
    color: #404942;
    font-weight: 700;
  }
  table.criteria {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    margin-top: 3mm;
    border: 0.35mm solid #c9cec9;
  }
  table.criteria th {
    height: 7mm;
    background: #004328;
    color: #fff;
    padding: 1.5mm 2.5mm;
    font-size: 9.5px;
  }
  table.criteria th:first-child { width: 8mm; text-align: center; }
  table.criteria th:last-child { width: 22mm; text-align: center; }
  table.criteria td {
    height: 7mm;
    padding: 0.8mm 2.5mm;
    border-top: 0.25mm solid #dfe4df;
    vertical-align: middle;
    font-size: 8.8px;
  }
  table.criteria tr.section td {
    height: 6mm;
    background: #e7ece8;
    color: #101b30;
    font-weight: 700;
    font-size: 9.5px;
  }
  table.criteria td.number,
  table.criteria td.score { text-align: center; }
  table.criteria td.score {
    color: #004328;
    font-size: 11px;
    font-weight: 700;
>>>>>>> origin/master
  }
  .signatures {
    width: 100%;
    border-spacing: 3mm 0;
    margin-top: 3mm;
  }
  .signatures td {
    width: 50%;
    border: 0.35mm solid #c9cec9;
    border-top: 1.2mm solid #004328;
    border-radius: 2mm;
    padding: 2mm 3mm;
  }
  .signatures h4 { margin: 0; color: #101b30; font-size: 10.5px; }
  .signatures img {
    display: block;
    width: 88%;
    height: 17mm;
    margin: 1mm auto 0;
    object-fit: contain;
  }
  .locked-note {
    margin-top: 3mm;
    border-radius: 2mm;
    background: #edf7f1;
    color: #004328;
    padding: 2mm 3mm;
    text-align: center;
    font-size: 8.8px;
  }
</style>
</head>
<body>
  <div class="page">
<<<<<<< HEAD
    <img class="accreditation-logo" src="{{ $accreditationLogo }}" alt="الاعتماد المهني">
=======
>>>>>>> origin/master
    <table class="brand-bar">
      <tr>
        <td>
          <div class="brand-title">{{ $centerName }}</div>
          <div class="brand-subtitle">منصة اختبارات العمالة — ملف العامل{{ $case->has_practical ? ' والتقييم العملي' : '' }}</div>
        </td>
        <td>
          <div class="brand-meta">التاريخ: {{ now()->format('d/m/Y') }}<br>رقم التذكرة: {{ $case->ticket_number }}</div>
        </td>
      </tr>
    </table>

    <div class="section-title">
      <span class="mark">1</span>
      <span class="text">بيانات العامل</span>
    </div>
    <table class="card">
      <tr><td class="label">اسم العامل</td><td class="value">{{ $case->full_name }}</td></tr>
      <tr><td class="label">المهنة</td><td class="value">{{ $case->occupation }}</td></tr>
      <tr><td class="label">رقم الجواز</td><td class="value">{{ $case->passport_number }}</td></tr>
      <tr><td class="label">رقم التذكرة</td><td class="value">{{ $case->ticket_number }}</td></tr>
    </table>

    <div class="section-title">
      <span class="mark">2</span>
      <span class="text">توقيت مراحل الاختبار</span>
    </div>
    <table class="timeline">
      <tr>
        <td><span class="step">الاستقبال</span><span class="time">{{ $receptionTime }}</span></td>
        @if($case->has_theory)
        <td><span class="step">المختبر النظري</span><span class="time">{{ $theoryTime }}</span></td>
        @endif
        @if($case->has_practical)
        <td><span class="step">المختبر العملي</span><span class="time">{{ $practicalTime }}</span></td>
        @endif
      </tr>
    </table>
    <div class="section-title">
      <span class="mark">3</span>
      <span class="text">مستندات العامل</span>
    </div>
    <div class="documents">
      @foreach ($images as $image)
        <div class="document">
          <div class="document-head">
            <h3>{{ $image['label'] }}</h3>
            <p>{{ $image['station'] }} — {{ $image['time'] }}</p>
          </div>
          <div class="image-frame">
            <img class="doc-img" src="{{ $image['src'] }}" alt="{{ $image['label'] }}">
          </div>
        </div>
      @endforeach
    </div>
  </div>

  @if($case->has_practical)
  <div class="page">
<<<<<<< HEAD
    <img class="accreditation-logo" src="{{ $accreditationLogo }}" alt="الاعتماد المهني">
    <h1 class="evaluation-heading">نموذج التقييم العملي — {{ $templateName }}</h1>
    <table class="evaluation-card">
      <tr>
        <td class="label">مركز الاختبار</td><td>{{ $centerName }}</td>
        <td class="label">التاريخ</td><td>{{ $evaluation->signed_at->format('d/m/Y') }}</td>
      </tr>
      <tr>
        <td class="label">المهنة</td><td>{{ $case->occupation }}</td>
        <td class="label">اسم العامل</td><td>{{ $case->full_name }}</td>
      </tr>
      <tr>
        <td class="label">رقم التذكرة</td><td>{{ $case->ticket_number }}</td>
        <td class="label">رقم الجواز</td><td>{{ $case->passport_number }}</td>
      </tr>
      <tr>
=======
    <table class="brand-bar">
      <tr>
        <td>
          <div class="brand-title">{{ $centerName }}</div>
          <div class="brand-subtitle">نموذج التقييم العملي — {{ $templateName }} — ملف العامل رقم {{ $case->ticket_number }}</div>
        </td>
        <td>
          <div class="brand-meta">تاريخ التوقيع: {{ $evaluation->signed_at->format('d/m/Y') }}<br>رقم التذكرة: {{ $case->ticket_number }}</div>
        </td>
      </tr>
    </table>

    <table class="evaluation-card">
      <tr>
>>>>>>> origin/master
        <td class="label">المهمة العملية</td><td colspan="3">{{ $evaluation->task }}</td>
      </tr>
      <tr>
        <td class="label">درجة الصعوبة</td><td>{{ $difficulty }}</td>
        <td class="label">المقيّم</td><td>{{ $evaluation->evaluator_name }}</td>
      </tr>
      <tr>
<<<<<<< HEAD
        <td class="label">بيانات المقيّم</td><td colspan="3">{{ $evaluation->evaluator_id_number }}</td>
      </tr>
    </table>

    <div class="scale-legend">
      @foreach ($scale as $score => $label)
        {{ $score }} = {{ $label }}{{ ! $loop->last ? ' · ' : '' }}
      @endforeach
    </div>
    <table class="criteria">
      <colgroup>
        <col class="number-column">
        <col>
        <col class="score-column" span="6">
      </colgroup>
      <thead>
        <tr>
          <th class="number" rowspan="2">م</th>
          <th rowspan="2">المعيار</th>
          <th colspan="6">التقييم</th>
        </tr>
        <tr>
          @foreach ($scale as $score => $label)
            <th class="score">{{ $score }}</th>
          @endforeach
=======
        <td class="label">رقم هوية المقيّم</td><td colspan="3">{{ $evaluation->evaluator_id_number }}</td>
      </tr>
    </table>

    <table class="criteria">
      <thead>
        <tr>
          <th>م</th>
          <th>المعيار</th>
          <th>الدرجة</th>
>>>>>>> origin/master
        </tr>
      </thead>
      <tbody>
        @foreach ($sections as $sectionTitle => $criteria)
<<<<<<< HEAD
          <tr class="section"><td colspan="8">{{ $sectionTitle }}</td></tr>
          @foreach ($criteria as $key => $criterion)
            <tr data-criterion="{{ $key }}">
              <td class="number">{{ $key }}</td>
              <td>{{ $criterion }}</td>
              @foreach ($scale as $score => $label)
                <td class="score" data-score="{{ $score }}">
                  @if ((string) ($evaluation->scores[$key] ?? '') === (string) $score)
                    <span class="selected-score">✓</span>
                  @endif
                </td>
              @endforeach
=======
          <tr class="section"><td colspan="3">{{ $sectionTitle }}</td></tr>
          @foreach ($criteria as $key => $criterion)
            <tr>
              <td class="number">{{ $key }}</td>
              <td>{{ $criterion }}</td>
              <td class="score">{{ $evaluation->scores[$key] ?? '—' }}</td>
>>>>>>> origin/master
            </tr>
          @endforeach
        @endforeach
      </tbody>
    </table>

    <table class="signatures">
      <tr>
        <td>
          <h4>توقيع المقيّم</h4>
          <img src="{{ $evaluatorSignature }}" alt="توقيع المقيّم">
        </td>
        <td>
          <h4>توقيع العامل</h4>
          <img src="{{ $workerSignature }}" alt="توقيع العامل">
        </td>
      </tr>
    </table>

    <div class="locked-note">تم إقفال النموذج بعد اكتمال التوقيعين، ولا يمكن إجراء تعديل عليه بعد التوقيع.</div>
  </div>
  @endif
</body>
</html>
