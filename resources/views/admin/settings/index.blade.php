@extends('layouts.admin')

@section('page-title', 'Contact Settings')

@section('main-content')
<div class="bg-surface border border-line rounded-lg shadow p-6">
    <form action="{{ route('admin.settings.update') }}" method="POST">
        @csrf
        @method('PUT')
        
        <div class="grid md:grid-cols-2 gap-6">
            <div>
                <label class="block text-fg font-semibold mb-2">Phone Number</label>
                <input type="text" name="phone" value="{{ old('phone', $settings->phone) }}" 
                    class="w-full px-4 py-2 border border-line-strong rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
            </div>

            <div>
                <label class="block text-fg font-semibold mb-2">Email Address</label>
                <input type="email" name="email" value="{{ old('email', $settings->email) }}" 
                    class="w-full px-4 py-2 border border-line-strong rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
            </div>

            <div>
                <label class="block text-fg font-semibold mb-2">WhatsApp Number</label>
                <input type="text" name="whatsapp" value="{{ old('whatsapp', $settings->whatsapp) }}" 
                    placeholder="+1234567890"
                    class="w-full px-4 py-2 border border-line-strong rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
            </div>

            <div>
                <label class="block text-fg font-semibold mb-2">Business Hours</label>
                <input type="text" name="business_hours" value="{{ old('business_hours', $settings->business_hours) }}" 
                    placeholder="Monday - Sunday: 9:00 AM - 6:00 PM"
                    class="w-full px-4 py-2 border border-line-strong rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
            </div>

            <div>
                <label class="block text-fg font-semibold mb-2">Facebook Page URL</label>
                <input type="url" name="facebook" value="{{ old('facebook', $settings->facebook) }}" 
                    placeholder="https://facebook.com/yourpage"
                    class="w-full px-4 py-2.5 border border-line-strong rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40 font-medium">
                @if($settings->facebook)
                <div class="mt-2 px-3 py-2 bg-info/10 border border-info/30 rounded-lg">
                    <p class="text-xs font-semibold text-info mb-1">Current URL</p>
                    <a href="{{ $settings->facebook }}" target="_blank" rel="noopener noreferrer"
                        class="block text-sm font-semibold text-info break-all hover:underline">
                        {{ $settings->facebook }}
                    </a>
                </div>
                @endif
            </div>

            <div>
                <label class="block text-fg font-semibold mb-2">Messenger URL</label>
                <input type="url" name="messenger" value="{{ old('messenger', $settings->messenger) }}" 
                    placeholder="https://m.me/yourpage"
                    class="w-full px-4 py-2.5 border border-line-strong rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40 font-medium">
                @if($settings->messenger)
                <div class="mt-2 px-3 py-2 bg-accent/10 border border-accent/30 rounded-lg">
                    <p class="text-xs font-semibold text-accent-hover mb-1">Current URL</p>
                    <a href="{{ $settings->messenger }}" target="_blank" rel="noopener noreferrer"
                        class="block text-sm font-semibold text-accent-hover break-all hover:underline">
                        {{ $settings->messenger }}
                    </a>
                </div>
                @endif
            </div>

            <div class="md:col-span-2">
                <label class="block text-fg font-semibold mb-2">Google Form URL (Contact Form)</label>
                <input type="url" name="google_form_url" value="{{ old('google_form_url', $settings->google_form_url) }}" 
                    placeholder="https://forms.gle/yourformid"
                    class="w-full px-4 py-2.5 border border-line-strong rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40 font-medium">
                <p class="text-sm text-fg-muted mt-1">When clients click the email link, they'll be directed to this Google Form instead of opening their email client</p>
                @if($settings->google_form_url)
                <div class="mt-2 px-3 py-2 bg-success/10 border border-success/30 rounded-lg">
                    <p class="text-xs font-semibold text-success mb-1">Current URL</p>
                    <a href="{{ $settings->google_form_url }}" target="_blank" rel="noopener noreferrer"
                        class="block text-sm font-semibold text-success break-all hover:underline">
                        {{ $settings->google_form_url }}
                    </a>
                </div>
                @endif
            </div>
        </div>

        <div class="mt-6">
            <label class="block text-fg font-semibold mb-2">Address</label>
            <textarea name="address" rows="3" 
                class="w-full px-4 py-2 border border-line-strong rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">{{ old('address', $settings->address) }}</textarea>
        </div>

        <div class="mt-8">
            <button type="submit" class="bg-accent text-on-accent px-6 py-3 rounded-lg hover:bg-accent-hover transition">
                Update Settings
            </button>
        </div>
    </form>
</div>
@endsection
