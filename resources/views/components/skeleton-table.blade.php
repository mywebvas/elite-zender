@props([
    'rows' => 5,
    'columns' => 4,
])

<div {{ $attributes->merge(['class' => 'overflow-x-auto']) }}>
    <table class="min-w-full divide-y divide-slate-200 dark:divide-white/10">
        <thead class="bg-slate-50 dark:bg-white/[0.02]">
            <tr>
                @for($i = 0; $i < $columns; $i++)
                    <th class="px-6 py-3 text-left">
                        <x-skeleton variant="text" width="half" />
                    </th>
                @endfor
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 dark:divide-white/10">
            @for($row = 0; $row < $rows; $row++)
                <tr>
                    @for($col = 0; $col < $columns; $col++)
                        <td class="px-6 py-4">
                            <x-skeleton variant="text" />
                        </td>
                    @endfor
                </tr>
            @endfor
        </tbody>
    </table>
</div>