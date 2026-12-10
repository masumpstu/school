<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class WebsiteController extends Controller
{
    public const SECTIONS = [
        'slider' => 'Slider', 'cards' => 'Homepage Cards', 'about' => 'About / Principal Message', 'notices' => 'Notice Board',
        'stats' => 'Statistics', 'teachers' => 'Teachers', 'departments' => 'Departments / Academic', 'events' => 'Events', 'video' => 'Featured Video',
        'gallery' => 'Gallery', 'map' => 'Map & Contact',
    ];

    public function edit()
    {
        $w = tsetting('website', []);
        $order = $w['sections'] ?? array_keys(self::SECTIONS);
        $all = array_unique(array_merge($order, array_keys(self::SECTIONS)));
        return view('admin.website.settings', ['w' => $w, 'order' => $order, 'all' => $all, 'sections' => self::SECTIONS]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'tagline' => 'nullable|string|max:255', 'about' => 'nullable|string|max:5000', 'established' => 'nullable|string|max:20',
            'principal_name' => 'nullable|string|max:255', 'principal_message' => 'nullable|string|max:5000',
            'principal_photo' => 'nullable|image|max:2048', 'about_image' => 'nullable|image|max:4096',
            'primary' => 'nullable|string|max:9', 'header_style' => 'nullable|in:light,dark,primary',
            'slide_duration' => 'nullable|integer|min:2|max:30', 'hotline' => 'nullable|string|max:50',
            'video_url' => 'nullable|url|max:500', 'map_embed' => 'nullable|string|max:2000',
            'footer_text' => 'nullable|string|max:1000', 'facebook' => 'nullable|url|max:255', 'youtube' => 'nullable|url|max:255',
            'show_online_admission' => 'nullable|boolean', 'show_results' => 'nullable|boolean',
            'enabled' => 'nullable|array', 'order' => 'nullable|array',
        ]);
        $w = tsetting('website', []);
        foreach (['tagline', 'about', 'established', 'principal_name', 'principal_message', 'primary', 'header_style', 'slide_duration', 'hotline', 'video_url', 'footer_text', 'facebook', 'youtube'] as $k) {
            $w[$k] = $data[$k] ?? null;
        }
        // only keep the src of an iframe for the map (prevents arbitrary html)
        $map = $data['map_embed'] ?? '';
        if (preg_match('/src="([^"]+)"/', $map, $m)) {
            $map = $m[1];
        }
        $w['map_embed'] = str_starts_with((string) $map, 'https://www.google.com/maps') ? $map : null;
        $w['show_online_admission'] = $request->boolean('show_online_admission');
        $w['show_results'] = $request->boolean('show_results');
        foreach (['principal_photo', 'about_image'] as $img) {
            if ($request->hasFile($img)) {
                $w[$img] = store_upload($request->file($img), 'website', 'image');
            }
        }
        $order = $request->input('order', []);
        asort($order);
        $w['sections'] = array_values(array_filter(array_keys($order), fn ($k) => in_array($k, (array) $request->input('enabled', []), true) && isset(self::SECTIONS[$k])));
        tenant()->putSettings(['website' => $w]);
        return back()->with('success', __('Website settings saved.'));
    }
}
