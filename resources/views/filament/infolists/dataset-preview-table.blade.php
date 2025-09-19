<div class="rounded-lg border bg-white dark:bg-gray-800 dark:border-gray-700">
    @php
        $previewData = $getState();
        $headers = $getRecord()->columns_info['headers'] ?? [];
    @endphp

    @if(!empty($previewData) && !empty($headers))
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        @foreach($headers as $header)
                            <th class="px-2 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider border-r border-gray-200 dark:border-gray-600 last:border-r-0 max-w-20 min-w-16 whitespace-normal leading-tight">
                                <div class="break-words hyphens-auto">
                                    {{ $header }}
                                </div>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach(array_slice($previewData, 0, 5) as $row)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            @foreach($row as $cell)
                                <td class="px-2 py-2 text-sm text-gray-900 dark:text-gray-100 hover:text-gray-900 dark:hover:text-gray-900 border-r border-gray-200 dark:border-gray-600 last:border-r-0 max-w-20 min-w-16 break-words">
                                    <div class="truncate" title="{{ $cell }}">
                                        {{ $cell }}
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        
        @if(count($previewData) > 5)
            <div class="px-4 py-2 bg-gray-50 dark:bg-gray-700 text-sm text-gray-600 dark:text-gray-400 border-t">
                Showing first 5 rows of {{ count($previewData) }} sample rows
            </div>
        @endif
    @else
        <div class="p-4 text-gray-500 dark:text-gray-400 text-center">
            No preview data available
        </div>
    @endif
</div>