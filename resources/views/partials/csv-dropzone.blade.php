{{-- Reusable CSV drop zone. Pass $id (string) to scope all element IDs. --}}
<div id="dropZone-{{ $id }}"
    onclick="document.getElementById('csvFile-{{ $id }}').click()"
    ondragover="event.preventDefault();this.classList.add('drag-over')"
    ondragleave="this.classList.remove('drag-over')"
    ondrop="dropFile(event,'{{ $id }}')"
    class="border-2 border-dashed border-gray-200 hover:border-blue-400 rounded-lg py-8 text-center cursor-pointer transition-colors">

    <div id="dropIdle-{{ $id }}">
        <svg class="w-8 h-8 text-gray-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
        </svg>
        <p class="text-sm text-gray-500">Drop CSV here or <span class="text-blue-600 font-medium">browse</span></p>
    </div>

    <div id="dropSelected-{{ $id }}" class="hidden">
        <svg class="w-7 h-7 text-blue-500 mx-auto mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <p id="csvFileName-{{ $id }}" class="text-sm font-medium text-blue-700"></p>
        <button type="button"
            onclick="event.stopPropagation();clearCsv('{{ $id }}')"
            class="text-xs text-gray-400 hover:text-red-500 mt-1">
            Remove
        </button>
    </div>
</div>

<input type="file" name="csv_file" id="csvFile-{{ $id }}"
    accept=".csv,text/csv" class="hidden"
    onchange="pickFile(this,'{{ $id }}')">
