@extends('layouts.admin')

@section('page-title', 'Manage Event Packages - ' . $venue->name)

@section('main-content')
<div class="mb-6">
    <a href="{{ route('admin.venues.index') }}" class="text-purple-600 hover:text-purple-800 font-semibold">
        <x-hi name="arrow-left" class="mr-2" />Back to Venues
    </a>
</div>

<div class="bg-white rounded-lg shadow p-6 mb-6">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">{{ $venue->name }}</h2>
            <p class="text-gray-600">Manage event packages for this venue</p>
        </div>
        <button onclick="document.getElementById('addPackageModal').classList.remove('hidden')" 
            class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 transition">
            <x-hi name="plus" class="mr-2" />Add Package
        </button>
    </div>

    @if($packages->count() > 0)
    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($packages as $package)
        <div class="border rounded-lg p-6 {{ $package->is_active ? 'bg-white' : 'bg-gray-50' }}">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h3 class="text-xl font-bold text-gray-800">{{ $package->name }}</h3>
                    @if(!$package->is_active)
                    <span class="text-xs bg-gray-500 text-white px-2 py-1 rounded-full">Inactive</span>
                    @endif
                    @if($package->hasTimeBasedPricing())
                    <span class="text-xs bg-purple-100 text-purple-700 px-2 py-1 rounded-full ml-1">
                        <x-hi name="clock" class="mr-1" />Time-based
                    </span>
                    @endif
                </div>
                <div>
                    @if($package->hasTimeBasedPricing())
                    <div class="text-right">
                        <div class="text-sm text-gray-600 mb-1">Starting at</div>
                        <div class="text-2xl font-bold text-purple-600">
                            ₱{{ number_format(min($package->price_morning ?? $package->price, $package->price_afternoon ?? $package->price, $package->price_evening ?? $package->price), 2) }}
                        </div>
                    </div>
                    @else
                    <div class="text-2xl font-bold text-purple-600">
                        ₱{{ number_format($package->price, 2) }}
                    </div>
                    @endif
                </div>
            </div>

            @if($package->description)
            <p class="text-gray-600 text-sm mb-4">{{ $package->description }}</p>
            @endif

            @if($package->hasTimeBasedPricing())
            <div class="mb-4 p-3 bg-purple-50 rounded-lg">
                <p class="text-xs font-semibold text-purple-700 mb-2">Time Slot Pricing:</p>
                <div class="grid grid-cols-3 gap-2 text-xs">
                    @if($package->price_morning)
                    <div class="text-center">
                        <x-hi name="sun" class="text-blue-500" />
                        <div class="font-semibold">Morning</div>
                        <div class="text-purple-600">₱{{ number_format($package->price_morning, 0) }}</div>
                    </div>
                    @endif
                    @if($package->price_afternoon)
                    <div class="text-center">
                        <x-hi name="cloud" class="text-orange-500" />
                        <div class="font-semibold">Afternoon</div>
                        <div class="text-purple-600">₱{{ number_format($package->price_afternoon, 0) }}</div>
                    </div>
                    @endif
                    @if($package->price_evening)
                    <div class="text-center">
                        <x-hi name="moon" class="text-indigo-500" />
                        <div class="font-semibold">Evening</div>
                        <div class="text-purple-600">₱{{ number_format($package->price_evening, 0) }}</div>
                    </div>
                    @endif
                </div>
                <div class="text-center mt-2 pt-2 border-t border-purple-200">
                    <div class="font-semibold">Full Day</div>
                    <div class="text-purple-600">₱{{ number_format($package->price, 0) }}</div>
                </div>
            </div>
            @endif

            @if($package->inclusions && count($package->inclusions) > 0)
            <div class="mb-4">
                <p class="font-semibold text-gray-700 text-sm mb-2">Inclusions:</p>
                <ul class="text-sm text-gray-600 space-y-1">
                    @foreach($package->inclusions as $inclusion)
                    <li><x-hi name="check" class="text-green-500 mr-2" />{{ $inclusion }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <div class="flex space-x-2 mt-4">
                <button onclick="editPackage({{ $package->id }})" 
                    class="flex-1 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition text-sm">
                    <x-hi name="pencil-square" class="mr-1" />Edit
                </button>
                
                <form action="{{ route('admin.venues.packages.toggle', [$venue, $package]) }}" method="POST" class="flex-1">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="w-full bg-yellow-600 text-white px-4 py-2 rounded hover:bg-yellow-700 transition text-sm">
                        <x-hi :name="$package->is_active ? 'check-circle' : 'no-symbol'" class="mr-1" />Toggle
                    </button>
                </form>
                
                <form action="{{ route('admin.venues.packages.destroy', [$venue, $package]) }}" method="POST" onsubmit="return confirm('Delete this package?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700 transition text-sm">
                        <x-hi name="trash" />
                    </button>
                </form>
            </div>
        </div>
        @endforeach
    </div>
    @else
    <div class="text-center py-12">
        <x-hi name="archive-box" class="text-gray-300 text-6xl mb-4" />
        <p class="text-gray-600 text-xl mb-4">No packages yet</p>
        <button onclick="document.getElementById('addPackageModal').classList.remove('hidden')" 
            class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 transition">
            <x-hi name="plus" class="mr-2" />Add Your First Package
        </button>
    </div>
    @endif
</div>

<!-- Add Package Modal -->
<div id="addPackageModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-8 max-w-2xl w-full mx-4 max-h-screen overflow-y-auto">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-2xl font-bold text-gray-800">Add Event Package</h3>
            <button onclick="document.getElementById('addPackageModal').classList.add('hidden')" class="text-gray-500 hover:text-gray-700">
                <x-hi name="x-mark" class="text-2xl" />
            </button>
        </div>

        <form action="{{ route('admin.venues.packages.store', $venue) }}" method="POST">
            @csrf
            <div class="space-y-4">
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Package Name *</label>
                    <input type="text" name="name" required placeholder="e.g., Birthday Package, Wedding Package"
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600">
                </div>

                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Description</label>
                    <textarea name="description" rows="3" placeholder="Brief description of the package"
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600"></textarea>
                </div>

                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Price *</label>
                    <input type="number" name="price" required min="0" step="0.01" placeholder="0.00"
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600">
                    <p class="text-xs text-gray-500 mt-1">Base price (Full Day)</p>
                </div>

                <!-- Time-Based Pricing Section -->
                <div class="border-t pt-4">
                    <div class="flex items-center justify-between mb-4">
                        <label class="block text-gray-700 font-semibold">Time-Based Pricing (Optional)</label>
                        <label class="flex items-center cursor-pointer">
                            <input type="checkbox" id="hasTimeBasedPricing" name="has_time_based_pricing" value="1" 
                                   onchange="toggleTimeBasedPricing()"
                                   class="mr-2 w-4 h-4 text-purple-600 focus:ring-purple-500 border-gray-300 rounded">
                            <span class="text-sm text-gray-600">Enable time-based pricing</span>
                        </label>
                    </div>
                    
                    <div id="timeBasedPricingFields" class="hidden space-y-3 bg-gray-50 p-4 rounded-lg">
                        <p class="text-xs text-gray-600 mb-3">
                            <x-hi name="information-circle" class="text-blue-500 mr-1" />
                            Set different prices for specific time slots. Leave blank to use base price.
                        </p>
                        
                        <div class="grid md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <x-hi name="sun" class="text-blue-500 mr-1" />Morning (8AM-12PM)
                                </label>
                                <input type="number" name="price_morning" min="0" step="0.01" placeholder="Optional"
                                    class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <x-hi name="cloud" class="text-orange-500 mr-1" />Afternoon (1PM-5PM)
                                </label>
                                <input type="number" name="price_afternoon" min="0" step="0.01" placeholder="Optional"
                                    class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 text-sm">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <x-hi name="moon" class="text-indigo-500 mr-1" />Evening (6PM-10PM)
                                </label>
                                <input type="number" name="price_evening" min="0" step="0.01" placeholder="Optional"
                                    class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Inclusions</label>
                    <div id="inclusionsContainer">
                        <div class="flex space-x-2 mb-2">
                            <input type="text" name="inclusions[]" placeholder="e.g., Tables and chairs"
                                class="flex-1 px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600">
                            <button type="button" onclick="addInclusion()" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                                <x-hi name="plus" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex space-x-4">
                <button type="submit" class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 transition">
                    <x-hi name="check" class="mr-2" />Add Package
                </button>
                <button type="button" onclick="document.getElementById('addPackageModal').classList.add('hidden')" 
                    class="bg-gray-300 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Package Modal -->
<div id="editPackageModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-8 max-w-2xl w-full mx-4 max-h-screen overflow-y-auto">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-2xl font-bold text-gray-800">Edit Package</h3>
            <button onclick="document.getElementById('editPackageModal').classList.add('hidden')" class="text-gray-500 hover:text-gray-700">
                <x-hi name="x-mark" class="text-2xl" />
            </button>
        </div>

        <form id="editPackageForm" method="POST">
            @csrf
            @method('PUT')
            <div class="space-y-4">
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Package Name *</label>
                    <input type="text" name="name" id="edit_name" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600">
                </div>

                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Description</label>
                    <textarea name="description" id="edit_description" rows="3"
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600"></textarea>
                </div>

                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Price *</label>
                    <input type="number" name="price" id="edit_price" required min="0" step="0.01"
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600">
                    <p class="text-xs text-gray-500 mt-1">Base price (Full Day)</p>
                </div>

                <!-- Time-Based Pricing Section -->
                <div class="border-t pt-4">
                    <div class="flex items-center justify-between mb-4">
                        <label class="block text-gray-700 font-semibold">Time-Based Pricing (Optional)</label>
                        <label class="flex items-center cursor-pointer">
                            <input type="checkbox" id="edit_hasTimeBasedPricing" name="has_time_based_pricing" value="1" 
                                   onchange="toggleEditTimeBasedPricing()"
                                   class="mr-2 w-4 h-4 text-purple-600 focus:ring-purple-500 border-gray-300 rounded">
                            <span class="text-sm text-gray-600">Enable time-based pricing</span>
                        </label>
                    </div>
                    
                    <div id="edit_timeBasedPricingFields" class="hidden space-y-3 bg-gray-50 p-4 rounded-lg">
                        <p class="text-xs text-gray-600 mb-3">
                            <x-hi name="information-circle" class="text-blue-500 mr-1" />
                            Set different prices for specific time slots. Leave blank to use base price.
                        </p>
                        
                        <div class="grid md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <x-hi name="sun" class="text-blue-500 mr-1" />Morning (8AM-12PM)
                                </label>
                                <input type="number" name="price_morning" id="edit_price_morning" min="0" step="0.01" placeholder="Optional"
                                    class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <x-hi name="cloud" class="text-orange-500 mr-1" />Afternoon (1PM-5PM)
                                </label>
                                <input type="number" name="price_afternoon" id="edit_price_afternoon" min="0" step="0.01" placeholder="Optional"
                                    class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 text-sm">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <x-hi name="moon" class="text-indigo-500 mr-1" />Evening (6PM-10PM)
                                </label>
                                <input type="number" name="price_evening" id="edit_price_evening" min="0" step="0.01" placeholder="Optional"
                                    class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Inclusions</label>
                    <div id="editInclusionsContainer"></div>
                    <button type="button" onclick="addEditInclusion()" class="mt-2 bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 text-sm">
                        <x-hi name="plus" class="mr-1" />Add Inclusion
                    </button>
                </div>
            </div>

            <div class="mt-6 flex space-x-4">
                <button type="submit" class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 transition">
                    <x-hi name="check" class="mr-2" />Update Package
                </button>
                <button type="button" onclick="document.getElementById('editPackageModal').classList.add('hidden')" 
                    class="bg-gray-300 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleTimeBasedPricing() {
    const checkbox = document.getElementById('hasTimeBasedPricing');
    const fields = document.getElementById('timeBasedPricingFields');
    
    if (checkbox.checked) {
        fields.classList.remove('hidden');
    } else {
        fields.classList.add('hidden');
        // Clear the fields when disabled
        fields.querySelectorAll('input').forEach(input => input.value = '');
    }
}

function toggleEditTimeBasedPricing() {
    const checkbox = document.getElementById('edit_hasTimeBasedPricing');
    const fields = document.getElementById('edit_timeBasedPricingFields');
    
    if (checkbox.checked) {
        fields.classList.remove('hidden');
    } else {
        fields.classList.add('hidden');
    }
}

function addInclusion() {
    const container = document.getElementById('inclusionsContainer');
    const div = document.createElement('div');
    div.className = 'flex space-x-2 mb-2';
    div.innerHTML = `
        <input type="text" name="inclusions[]" placeholder="e.g., Sound system"
            class="flex-1 px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600">
        <button type="button" onclick="this.parentElement.remove()" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">
            ${heroIcon('minus')}
        </button>
    `;
    container.appendChild(div);
}

function addEditInclusion() {
    const container = document.getElementById('editInclusionsContainer');
    const div = document.createElement('div');
    div.className = 'flex space-x-2 mb-2';
    div.innerHTML = `
        <input type="text" name="inclusions[]" placeholder="e.g., Sound system"
            class="flex-1 px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600">
        <button type="button" onclick="this.parentElement.remove()" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">
            ${heroIcon('minus')}
        </button>
    `;
    container.appendChild(div);
}

function editPackage(id, name, description, price, inclusions) {
    // Fetch package data including time-based pricing
    fetch(`/admin/venues/{{ $venue->id }}/packages/${id}/data`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('editPackageForm').action = '{{ route('admin.venues.packages.update', [$venue, ':id']) }}'.replace(':id', id);
            document.getElementById('edit_name').value = data.name;
            document.getElementById('edit_description').value = data.description || '';
            document.getElementById('edit_price').value = data.price;
            
            // Set time-based pricing fields
            const hasTimePricing = data.has_time_based_pricing || (data.price_morning || data.price_afternoon || data.price_evening);
            document.getElementById('edit_hasTimeBasedPricing').checked = hasTimePricing;
            
            if (hasTimePricing) {
                document.getElementById('edit_timeBasedPricingFields').classList.remove('hidden');
            } else {
                document.getElementById('edit_timeBasedPricingFields').classList.add('hidden');
            }
            
            document.getElementById('edit_price_morning').value = data.price_morning || '';
            document.getElementById('edit_price_afternoon').value = data.price_afternoon || '';
            document.getElementById('edit_price_evening').value = data.price_evening || '';
            
            // Set inclusions
            const container = document.getElementById('editInclusionsContainer');
            container.innerHTML = '';
            
            if (data.inclusions && data.inclusions.length > 0) {
                data.inclusions.forEach(inclusion => {
                    const div = document.createElement('div');
                    div.className = 'flex space-x-2 mb-2';
                    div.innerHTML = `
                        <input type="text" name="inclusions[]" value="${inclusion}"
                            class="flex-1 px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600">
                        <button type="button" onclick="this.parentElement.remove()" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">
                            ${heroIcon('minus')}
                        </button>
                    `;
                    container.appendChild(div);
                });
            }
            
            document.getElementById('editPackageModal').classList.remove('hidden');
        })
        .catch(error => {
            console.error('Error fetching package data:', error);
            alert('Error loading package data. Please try again.');
        });
}
</script>
@endsection
