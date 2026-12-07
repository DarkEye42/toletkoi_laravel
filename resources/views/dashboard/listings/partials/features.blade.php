@php
    $featureDefinitions = [
        'has_parking' => 'Parking',
        'has_lift' => 'Lift / Elevator',
        'has_generator' => 'Generator Backup',
        'has_gas' => 'Gas Connection',
        'electricity_included' => 'Electricity Included',
        'water_included' => 'Water Included',
        'has_security' => '24/7 Security',
        'has_cctv' => 'CCTV Surveillance',
        'has_wifi' => 'Wi-Fi / Internet',
        'is_furnished' => 'Furnished',
        'has_ac' => 'Air Conditioning',
        'has_washing_machine' => 'Washing Machine',
        'shared_kitchen' => 'Shared Kitchen',
        'attached_bathroom' => 'Attached Bathroom',
    ];
    $currentFeatures = $features ?? null;
@endphp

<div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-100 space-y-4">
    <div>
        <h3 class="text-lg font-semibold text-dark">Amenities &amp; Facilities</h3>
        <p class="text-xs text-muted mt-1 mb-0">Select all facilities included with this property.</p>
    </div>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($featureDefinitions as $field => $label)
            @php
                $checked = (bool) old($field, $currentFeatures?->{$field} ?? false);
            @endphp
            <label class="flex items-center gap-2.5 rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm text-gray-700 hover:border-primary/40 cursor-pointer transition">
                <input type="hidden" name="{{ $field }}" value="0">
                <input type="checkbox" name="{{ $field }}" value="1" @checked($checked)
                       class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary/20">
                <span class="text-xs font-medium">{{ $label }}</span>
            </label>
        @endforeach
    </div>
</div>
