<x-filament-panels::page>
    @php($backups = $this->getBackups())

    <style>
        .kb-table{width:100%;border-collapse:collapse;font-size:.875rem}
        .kb-table th{text-align:left;font-weight:500;opacity:.65;padding:.5rem 1rem .5rem 0}
        .kb-table td{padding:.6rem 1rem .6rem 0;border-top:1px solid rgba(120,130,150,.2)}
        .kb-mono{font-family:ui-monospace,monospace;font-size:.78rem}
        .kb-help{font-size:.875rem;line-height:1.6;padding-left:1.2rem;margin:0}
    </style>

    <x-filament::section>
        @if (empty($backups))
            <p style="font-size:.875rem;opacity:.7">No backups yet. Click <strong>Create backup now</strong> to make the first one.</p>
        @else
            <div style="overflow-x:auto">
                <table class="kb-table">
                    <thead>
                        <tr><th>File</th><th>Created</th><th>Size</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($backups as $backup)
                            <tr>
                                <td class="kb-mono">{{ $backup['name'] }}</td>
                                <td>{{ $backup['date'] }}</td>
                                <td>{{ $backup['size'] }}</td>
                                <td style="text-align:right">
                                    <x-filament::button size="sm" color="gray" icon="heroicon-o-arrow-down-tray"
                                        wire:click="download(@js($backup['name']))">
                                        Download
                                    </x-filament::button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">How to restore</x-slot>
        <ol class="kb-help">
            <li>Unzip the backup with the backup password (BACKUP_ARCHIVE_PASSWORD in the server's .env file).</li>
            <li>Copy <code>storage/app/public</code> back into the site folder (uploaded images).</li>
            <li>Restore the database: copy <code>database/database.sqlite</code> back (SQLite), or import the <code>.sql</code> dump (MySQL).</li>
            <li>Keep the same APP_KEY in .env – it is needed to read encrypted settings.</li>
        </ol>
    </x-filament::section>
</x-filament-panels::page>
