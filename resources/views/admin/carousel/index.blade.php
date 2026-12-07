@extends('layouts.admin')

@section('page-title', 'Carousel Images')

@section('main-content')
<div class="mb-6 flex justify-between items-center">
    <h2 class="text-2xl font-bold text-fg">Manage Carousel Images</h2>
    <a href="{{ route('admin.carousel.create') }}" class="bg-accent text-on-accent px-6 py-3 rounded-lg hover:bg-accent-hover transition">
        <x-hi name="plus" class="mr-2" />Add New Image
    </a>
</div>

<div class="bg-surface border border-line rounded-lg shadow overflow-hidden">
    @if($images->count() > 0)
    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6 p-6">
        @foreach($images as $image)
        <div class="bg-surface-sunken rounded-lg overflow-hidden shadow-md">
            <div class="relative h-48">
                <img src="{{ asset('storage/' . $image->image_path) }}" alt="{{ $image->title }}" class="w-full h-full object-cover">
                <div class="absolute top-2 right-2 flex space-x-2">
                    @if($image->is_active)
                    <span class="bg-success/15 border border-success/30 text-success px-3 py-1 rounded-full text-xs font-semibold">Active</span>
                    @else
                    <span class="bg-surface-raised text-fg px-3 py-1 rounded-full text-xs font-semibold">Inactive</span>
                    @endif
                </div>
                <div class="absolute top-2 left-2">
                    <span class="bg-accent text-on-accent px-3 py-1 rounded-full text-xs font-semibold">Order: {{ $image->order }}</span>
                </div>
            </div>
            
            <div class="p-4">
                <h3 class="font-semibold text-fg mb-2">{{ $image->title ?: 'Untitled' }}</h3>
                <p class="text-sm text-fg-muted mb-4">Added {{ $image->created_at->diffForHumans() }}</p>
                
                <div class="flex flex-wrap gap-2">
                    <!-- Edit Button -->
                    <a href="{{ route('admin.carousel.edit', $image) }}" 
                       class="inline-flex items-center px-3 py-2 bg-info/15 border border-info/30 text-info text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                       title="Edit Image">
                        <x-hi name="pencil-square" class="mr-1" />Edit
                    </a>
                    
                    <!-- Toggle Active Button -->
                    <form action="{{ route('admin.carousel.toggle', $image) }}" method="POST" class="inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" 
                                class="inline-flex items-center px-3 py-2 {{ $image->is_active ? 'bg-warning/15 border border-warning/30' : 'bg-success/15 border border-success/30' }} text-fg text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                                title="{{ $image->is_active ? 'Hide from Homepage' : 'Show on Homepage' }}">
                            <x-hi :name="$image->is_active ? 'eye-slash' : 'eye'" class="mr-1" />{{ $image->is_active ? 'Hide' : 'Show' }}
                        </button>
                    </form>
                    
                    <!-- Delete Button -->
                    <form action="{{ route('admin.carousel.destroy', $image) }}" method="POST" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" 
                                class="inline-flex items-center px-3 py-2 bg-danger/15 border border-danger/30 text-danger text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                                title="Delete Image"
                                onclick="return confirm('Permanently delete this carousel image? This action cannot be undone.')">
                            <x-hi name="trash" class="mr-1" />Delete
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @else
    <div class="text-center py-12">
        <x-hi name="photo" class="text-fg-subtle text-6xl mb-4" />
        <p class="text-fg-muted text-xl mb-4">No carousel images yet</p>
        <a href="{{ route('admin.carousel.create') }}" class="inline-block bg-accent text-on-accent px-6 py-3 rounded-lg hover:bg-accent-hover transition">
            <x-hi name="plus" class="mr-2" />Add Your First Image
        </a>
    </div>
    @endif
</div>

<div class="mt-6 bg-info/10 border border-info/30 rounded-lg p-4">
    <h3 class="font-semibold text-info mb-2"><x-hi name="information-circle" class="mr-2" />Tips:</h3>
    <ul class="text-sm text-accent space-y-1">
        <li>• Images will be displayed in order (lowest number first)</li>
        <li>• Only active images will appear on the homepage carousel</li>
        <li>• Recommended image size: 1920x1080 pixels for best quality</li>
        <li>• Maximum file size: 5MB</li>
    </ul>
</div>
@endsection
