<x-filament-panels::page>
    @php
        $backups = $this->getBackups();
        $formatSize = fn ($bytes) => $bytes >= 1048576 ? number_format($bytes / 1048576, 1) . ' MB' : number_format(max($bytes, 1) / 1024, 0) . ' KB';
    @endphp

    <x-filament::section icon="heroicon-o-shield-check">
        <x-slot name="heading">Backups</x-slot>
        <x-slot name="description">
            A backup is created automatically every night at 03:00 and before every data reset. The last {{ \App\Services\DatabaseBackup::KEEP }} backups are kept.
            Download important backups to your computer to keep a copy outside the server.
        </x-slot>

        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:.875rem;">
                <thead>
                    <tr style="border-bottom:1px solid rgba(127,127,127,.3);">
                        @foreach (['File', 'Type', 'Created', 'Size', ''] as $h)
                            <th style="padding:.6rem .5rem; text-align:start; font-weight:600; white-space:nowrap;">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($backups as $backup)
                        @php
                            $type = match (true) {
                                str_contains($backup['name'], 'before-reset') => ['Before reset', 'danger'],
                                str_contains($backup['name'], 'daily') => ['Daily (automatic)', 'gray'],
                                default => ['Manual', 'info'],
                            };
                        @endphp
                        <tr wire:key="backup-{{ $backup['name'] }}" style="border-bottom:1px solid rgba(127,127,127,.15);">
                            <td style="padding:.6rem .5rem; font-family:monospace; font-size:.8rem;">{{ $backup['name'] }}</td>
                            <td style="padding:.6rem .5rem;"><x-filament::badge :color="$type[1]">{{ $type[0] }}</x-filament::badge></td>
                            <td style="padding:.6rem .5rem; white-space:nowrap;">
                                {{ $backup['date']->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                                <span style="opacity:.6;">({{ $backup['date']->diffForHumans() }})</span>
                            </td>
                            <td style="padding:.6rem .5rem;">{{ $formatSize($backup['size']) }}</td>
                            <td style="padding:.6rem .5rem; white-space:nowrap; text-align:end;">
                                <x-filament::button size="sm" icon="heroicon-o-arrow-down-tray" tag="a" :href="$this->downloadUrl($backup['name'])">
                                    Download
                                </x-filament::button>
                                <x-filament::button
                                    size="sm"
                                    color="danger"
                                    outlined
                                    icon="heroicon-o-trash"
                                    wire:click="deleteBackup('{{ $backup['name'] }}')"
                                    wire:confirm="Delete this backup permanently?"
                                >
                                    Delete
                                </x-filament::button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:1.5rem; text-align:center; opacity:.6;">No backups yet. Click "Create backup".</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <x-filament::section icon="heroicon-o-information-circle" collapsible collapsed>
        <x-slot name="heading">How to restore a backup</x-slot>
        <div style="font-size:.875rem; line-height:1.7;">
            Restoring replaces all current data, so it is done from hPanel, not from the app:
            <ol style="margin:.5rem 0 0; padding-inline-start:1.25rem; list-style:decimal;">
                <li>Download the backup file and unzip it (it becomes a <code>.sql</code> file).</li>
                <li>In hPanel open <strong>Databases → phpMyAdmin</strong> and select the app database.</li>
                <li>Open <strong>Import</strong>, choose the <code>.sql</code> file and click <strong>Import</strong>.</li>
            </ol>
        </div>
    </x-filament::section>
</x-filament-panels::page>
