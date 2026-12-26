<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<style>
  @page { margin: 0; }
  * { box-sizing: border-box; }
  body {
    margin: 0;
    font-family: ibmplexsansarabic, sans-serif;
    font-size: 11.5px;
    color: #191c1e;
  }
  .page {
    position: relative;
    width: 210mm;
    min-height: 250mm;
    padding: 14mm 15mm 17mm;
  }
  .page-2 { page-break-before: always; }
  .accreditation-logo {
    position: absolute;
    top: 1.5mm;
    left: 15mm;
    max-width: 45mm;
    max-height: 11mm;
  }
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
    word-wrap: break-word;
  }
  table.task-card {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    margin: 0 0 1.5mm;
  }
  table.task-card td {
    height: auto;
    padding: 0.5mm 1.2mm;
    vertical-align: top;
    font-size: 7.8px;
    line-height: 1.28;
    word-wrap: break-word;
  }
  table.task-card td.label {
    width: 20%;
    background: #f2f4f6;
    color: #404942;
    font-weight: 700;
    font-size: 7.4px;
    line-height: 1.25;
  }
  table.task-card td.equipment-value {
    font-weight: 700;
  }
  table.task-card td.scenario-value {
    color: #555555;
  }
  table.task-card td.steps-value {
    color: #333333;
  }
  .documents {
    width: 100%;
    border-collapse: separate;
    border-spacing: 1.5mm 3mm;
    margin-top: 3mm;
  }
  .document {
    width: 33%;
    border: 0.35mm solid #c9cec9;
    vertical-align: top;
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
    max-width: 90%;
    max-height: 43mm;
    margin: 1mm auto;
  }
  .evaluation-heading {
    margin: 0 0 3mm;
    color: #191c1e;
    font-size: 15px;
    word-wrap: break-word;
    text-align: center;
    text-decoration: underline;
  }
  .evaluation-card {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    margin-bottom: 2mm;
  }
  .evaluation-card td {
    width: 34%;
    padding: 1mm 1.5mm;
    word-wrap: break-word;
    vertical-align: top;
  }
  .evaluation-card td.label {
    width: 16%;
    font-weight: 700;
  }
  .scale-legend {
    border: 0.25mm solid #555;
    padding: 0.7mm 2mm;
    font-size: 7.6px;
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
    padding: 0.6mm 1mm;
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
  }
  .signatures {
    width: 100%;
    border-spacing: 3mm 0;
    margin-top: 2mm;
  }
  .signatures td {
    width: 50%;
    border: 0.35mm solid #c9cec9;
    border-top: 1.2mm solid #004328;
    padding: 1mm 2.5mm;
  }
  .signatures h4 { margin: 0; color: #101b30; font-size: 9.5px; }
  .signatures img {
    display: block;
    max-width: 88%;
    max-height: 14mm;
    margin: 0.5mm auto 0;
  }
  .locked-note {
    margin-top: 1.8mm;
    border-radius: 2mm;
    background: #edf7f1;
    color: #004328;
    padding: 1.2mm 3mm;
    text-align: center;
    font-size: 8.8px;
  }
</style>
</head>
<body>
  <div class="page">
    <img class="accreditation-logo" src="{{ $accreditationLogo }}" alt="الاعتماد المهني">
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
      <tr><td class="label">الفرع</td><td class="value">{{ $case->branch?->name ?? '—' }}</td></tr>
      <tr><td class="label">المهنة</td><td class="value">{{ $case->occupation }}</td></tr>
      <tr><td class="label">رقم الجواز</td><td class="value">{{ $case->passport_number }}</td></tr>
      <tr><td class="label">رقم التذكرة</td><td class="value">{{ $case->ticket_number }}</td></tr>
    </table>

    <div class="section-title">
      <span class="mark">2</span>
      <span class="text">مستندات العامل</span>
    </div>
    <table class="documents">
      @foreach (array_chunk($images, 3) as $row)
        <tr>
          @foreach ($row as $image)
            <td class="document">
              <div class="document-head">
                <h3>{{ $image['label'] }}</h3>
                <p>{{ $image['station'] }}</p>
              </div>
              <div class="image-frame">
                <img class="doc-img" src="{{ $image['src'] }}" alt="{{ $image['label'] }}">
              </div>
            </td>
          @endforeach
        </tr>
      @endforeach
    </table>
  </div>

  @if($case->has_practical)
  <div class="page page-2">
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
        <td class="label">المقيّم</td><td>{{ $evaluation->evaluator_name }}</td>
        <td class="label">بيانات المقيّم</td><td>{{ $evaluation->evaluator_id_number }}</td>
      </tr>
    </table>

    @if($taskCard)
    <table class="task-card">
      <tr>
        <td class="label">المعدات والأدوات والمستلزمات</td><td colspan="3" class="equipment-value">{!! nl2br(e($taskCardEquipment ?? '')) !!}</td>
      </tr>
      <tr>
        <td class="label">الموقف</td><td class="scenario-value">{{ $taskCardScenario ?? '' }}</td>
        <td class="label">مستوى الصعوبة</td><td>{{ $taskCard->difficulty->arabicName() }}</td>
      </tr>
      <tr>
        <td class="label">الخطوات الرئيسية</td><td colspan="3" class="steps-value">{!! nl2br(e($taskCardSteps ?? '')) !!}</td>
      </tr>
    </table>
    @endif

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
        </tr>
      </thead>
      <tbody>
        @foreach ($sections as $sectionTitle => $criteria)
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
