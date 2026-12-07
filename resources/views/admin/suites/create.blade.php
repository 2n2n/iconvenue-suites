@extends('layouts.admin')

@section('page-title', 'Create Suite')

@section('main-content')
<div class="bg-surface border border-line rounded-lg shadow p-6">
    <form action="{{ route('admin.suites.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        
        <div class="grid md:grid-cols-2 gap-6">
            <div>
                <label class="block text-fg font-semibold mb-2">Suite Name *</label>
                <input type="text" name="name" value="{{ old('name') }}" required 
                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
            </div>

            <div>
                <label class="block text-fg font-semibold mb-2">Room Number</label>
                <input type="text" name="room_number" value="{{ old('room_number') }}" maxlength="50"
                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40"
                    placeholder="e.g. 101, A-02, Suite 5">
                <p class="text-xs text-fg-muted mt-1">Optional identifier for this suite room.</p>
            </div>

            <div>
                <label class="block text-fg font-semibold mb-2">Type</label>
                <input type="text" value="Suite" readonly 
                    class="w-full px-4 py-2 border rounded-lg bg-surface-sunken text-fg-muted">
                <input type="hidden" name="type" value="suite">
            </div>

            <div>
                <label class="block text-fg font-semibold mb-2">Capacity *</label>
                <input type="number" name="capacity" value="{{ old('capacity') }}" required min="1"
                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
            </div>

            <div>
                <label class="block text-fg font-semibold mb-2">Regular Rate (per night) *</label>
                <input type="number" name="price_per_day" value="{{ old('price_per_day') }}" required min="0" step="0.01"
                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
            </div>
        </div>

        <div class="mt-6">
            <div class="bg-info/10 border border-info/30 rounded-lg p-4">
                <h3 class="text-lg font-bold text-info mb-2">
                    <x-hi name="information-circle" class="mr-2" />Suite Booking Information
                </h3>
                <p class="text-accent">
                    Suites use a standard 22-hour booking period with <strong>Check-in at 2:00 PM</strong> and <strong>Check-out at 12:00 PM</strong> the next day.
                    Time-based pricing is not applicable for suites.
                </p>
            </div>
        </div>

        <div class="mt-6">
            <label class="block text-fg font-semibold mb-2">Description *</label>
            <textarea name="description" rows="4" required 
                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">{{ old('description') }}</textarea>
        </div>

        <div class="mt-6">
            <label class="block text-fg font-semibold mb-2">Amenities (one per line)</label>
            <textarea name="amenities[]" rows="4" 
                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40" 
                placeholder="WiFi&#10;Air Conditioning&#10;Private Bathroom&#10;Mini Fridge"></textarea>
        </div>

        <div class="mt-6">
            <label class="block text-fg font-semibold mb-2">Images</label>
            <input type="file" name="images[]" multiple accept="image/*" id="suiteImagesInput"
                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40"
                onchange="previewSuiteImages(event)">
            @error('images.*')
            <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
            <p class="text-sm text-fg-muted mt-1">
                <x-hi name="information-circle" class="text-info mr-1" />
                Upload high-quality images (up to 10MB each). Original quality will be preserved.
            </p>
            
            <!-- Image Previews -->
            <div id="suiteImagePreviews" class="mt-4 hidden">
                <p class="text-sm text-fg-muted mb-2">Preview:</p>
                <div id="suitePreviewContainer" class="grid grid-cols-2 md:grid-cols-4 gap-4"></div>
            </div>
        </div>

        <div class="mt-6">
            <label class="flex items-center">
                <input type="checkbox" name="is_active" checked class="mr-2">
                <span class="text-fg font-semibold">Active</span>
            </label>
        </div>

        <div class="mt-8 flex space-x-4">
            <button type="submit" class="bg-accent text-on-accent px-6 py-3 rounded-lg hover:bg-accent-hover transition">
                <x-hi name="check" class="mr-2" />Create Suite
            </button>
            <a href="{{ route('admin.suites.index') }}" class="bg-surface-raised text-fg px-6 py-3 rounded-lg hover:bg-surface-raised transition">
                Cancel
            </a>
        </div>
    </form>
</div>

<script>
function previewSuiteImages(event) {
    const files = event.target.files;
    const previewContainer = document.getElementById('suitePreviewContainer');
    const previewSection = document.getElementById('suiteImagePreviews');
    
    // Clear previous previews
    previewContainer.innerHTML = '';
    
    if (files.length > 0) {
        previewSection.classList.remove('hidden');
        
        Array.from(files).forEach((file, index) => {
            // Validate file size (10MB = 10 * 1024 * 1024 bytes)
            if (file.size > 10 * 1024 * 1024) {
                alert(`File "${file.name}" is too large. Maximum size is 10MB.`);
                return;
            }
            
            // Validate file type
            if (!file.type.startsWith('image/')) {
                alert(`File "${file.name}" is not a valid image.`);
                return;
            }
            
            const reader = new FileReader();
            reader.onload = function(e) {
                const imageDiv = document.createElement('div');
                imageDiv.className = 'relative group';
                imageDiv.innerHTML = `
                    <img src="${e.target.result}" alt="Preview ${index + 1}" 
                         class="w-full h-32 object-cover rounded-lg shadow border">
                    <div class="absolute bottom-2 left-2 bg-black bg-opacity-50 text-fg text-xs px-2 py-1 rounded">
                        ${file.name}
                    </div>
                `;
                previewContainer.appendChild(imageDiv);
            }
            reader.readAsDataURL(file);
        });
    } else {
        previewSection.classList.add('hidden');
    }
}
</script>
@endsection
