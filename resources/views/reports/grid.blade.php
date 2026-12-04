    <table class="report">
        <thead>
            <tr>
                @foreach ($columns as $index => $column)
                    <th class="align-{{ $alignments[$index] }}" style="width: {{ $widths[$index] }}%;">{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($columns as $index => $column)
                        <td class="align-{{ $alignments[$index] }}">{{ $row[$index] ?? '' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="{{ count($columns) }}">{{ \App\Features\Reporting\DTOs\ReportTable::EMPTY_LINE }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
