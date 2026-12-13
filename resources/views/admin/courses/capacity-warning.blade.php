@php
    $capacityValue = form_old('admin', 'capacity', isset($courses) ? $courses->capacity : null);
    $showCapacityWarning = $capacityValue !== null && $capacityValue !== '' && (int) $capacityValue < $enrolledCount;
@endphp
<div class="alert alert-warning mt-2 mb-0{{ $showCapacityWarning ? '' : ' d-none' }}" id="capacity-warning"
     role="alert" aria-live="polite"
     data-enrolled-count="{{ $enrolledCount }}"
     data-count-text="{{ number_format($enrolledCount) }}"
     data-warning-template="{{ __('admin.courses.capacity_warning', ['count' => '__COUNT__']) }}">{{ __('admin.courses.capacity_warning', ['count' => number_format($enrolledCount)]) }}</div>
<script>
    (function () {
        var field = document.getElementById('capacity');
        var warning = document.getElementById('capacity-warning');

        if (!field || !warning) return;

        var enrolled = Number(warning.getAttribute('data-enrolled-count'));
        var template = warning.getAttribute('data-warning-template');
        var countText = warning.getAttribute('data-count-text');

        function updateCapacityWarning() {
            var value = field.value.trim();
            var show = value !== '' && Number(value) < enrolled;
            warning.classList.toggle('d-none', !show);
            warning.textContent = template.replace('__COUNT__', countText);
        }

        field.addEventListener('input', updateCapacityWarning);
        updateCapacityWarning();
    })();
</script>
