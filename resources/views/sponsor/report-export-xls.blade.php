<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>{{ $reportTitle }}</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      font-size: 12px;
      color: #111827;
    }

    h1 {
      font-size: 18px;
      margin: 0 0 4px;
    }

    .meta {
      margin-bottom: 12px;
      color: #4b5563;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th,
    td {
      border: 1px solid #cbd5e1;
      padding: 6px 8px;
      vertical-align: top;
    }

    th {
      background: #0f6f9c;
      color: #fff;
      font-weight: 700;
      text-align: left;
    }
  </style>
</head>
<body>
  <h1>{{ $reportTitle }}</h1>
  <div class="meta">
    <div><strong>Study:</strong> {{ $study->protocol_number }} - {{ $study->title }}</div>
    <div><strong>Generated:</strong> {{ now()->format('d M Y h:i A') }}</div>
  </div>

  <table>
    <thead>
      <tr>
        <th>Sr. No.</th>
        @foreach ($columns as $column)
          <th>{{ $column }}</th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @foreach ($rows as $rowIndex => $row)
        <tr>
          <td>{{ $rowIndex + 1 }}</td>
          @foreach ($row as $cell)
            <td>{{ $cell }}</td>
          @endforeach
        </tr>
      @endforeach
    </tbody>
  </table>
</body>
</html>
