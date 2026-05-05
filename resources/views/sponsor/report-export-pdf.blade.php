<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <title>{{ $reportTitle }}</title>
  <style>
    body {
      font-family: DejaVu Sans, sans-serif;
      font-size: 9px;
      color: #0f172a;
    }

    h1 {
      font-size: 18px;
      margin: 0 0 4px;
      color: #102a43;
    }

    .meta {
      margin-bottom: 12px;
      color: #475569;
      font-size: 10px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      table-layout: fixed;
    }

    th,
    td {
      border: 1px solid #cbd5e1;
      padding: 5px 6px;
      vertical-align: top;
      word-wrap: break-word;
    }

    th {
      background: #0f6f9c;
      color: #ffffff;
      font-weight: 700;
      text-align: left;
    }

    tbody tr:nth-child(even) td {
      background: #f8fafc;
    }
  </style>
</head>

<body>
  <h1>{{ $reportTitle }}</h1>
  <div class="meta">
    <div><strong>Study:</strong> {{ $study->protocol_number }} - {{ $study->title }}</div>
    <div><strong>Generated:</strong> {{ $generatedAt->format('d M Y h:i A') }}</div>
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
