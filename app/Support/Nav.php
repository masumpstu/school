<?php

namespace App\Support;

class Nav
{
    public static function groups($user): array
    {
        if (! $user) {
            return [];
        }
        if ($user->isSuperAdmin()) {
            return [['label' => 'Super Admin', 'icon' => 'shield', 'open' => true, 'items' => [
                ['label' => 'Dashboard', 'href' => route('sa.dashboard')],
                ['label' => 'Institutes', 'href' => route('sa.institutes.index')],
                ['label' => 'Plans', 'href' => route('sa.plans.index')],
                ['label' => 'Subscriptions', 'href' => route('sa.subscriptions')],
                ['label' => 'SMS Packages', 'href' => route('sa.sms-packages.index')],
                ['label' => 'SMS Recharge Requests', 'href' => route('sa.recharges')],
                ['label' => 'Platform Settings', 'href' => route('sa.settings')],
            ]]];
        }
        if (in_array($user->role, ['student', 'parent'], true)) {
            $items = [
                ['label' => 'Dashboard', 'url' => 'dashboard'], ['label' => 'My Profile', 'url' => 'my/profile'],
                ['label' => 'Attendance', 'url' => 'my/attendance'], ['label' => 'Fees & Dues', 'url' => 'my/fees'],
                ['label' => 'Homework', 'url' => 'my/homework'], ['label' => 'Class Routine', 'url' => 'my/routine'],
                ['label' => 'Exam Schedule', 'url' => 'my/exams'], ['label' => 'Results', 'url' => 'my/results'],
                ['label' => 'Live Classes', 'url' => 'my/live'], ['label' => 'Study Materials', 'url' => 'my/materials'],
                ['label' => 'Events & Notices', 'url' => 'my/events'], ['label' => 'Change Password', 'url' => 'profile'],
            ];
            return [['label' => $user->role === 'parent' ? 'Parent Panel' : 'Student Panel', 'icon' => 'academic', 'open' => true,
                'items' => array_map(fn ($i) => $i + ['href' => t_url($i['url'])], $items)]];
        }
        $groups = [];
        if ($user->role !== 'admin') {
            $mine = [['label' => 'Dashboard', 'url' => 'dashboard'], ['label' => 'My Application', 'url' => 'my/applications'], ['label' => 'My Salary', 'url' => 'my/salary']];
            if ($user->role === 'teacher') {
                $mine[] = ['label' => 'My Routine', 'url' => 'academic/routine?mine=1'];
            }
            $groups[] = ['label' => 'My Panel', 'icon' => 'home', 'open' => true, 'items' => array_map(fn ($i) => $i + ['href' => t_url($i['url'])], $mine)];
        }
        foreach (Menu::for($user) as $g) {
            if ($user->role !== 'admin' && $g['label'] === 'Dashboard') {
                continue;
            }
            $g['items'] = array_values(array_filter(array_map(function ($i) use ($user) {
                if ($user->role !== 'admin' && in_array($i['key'], ['my_application', 'profile'], true)) {
                    return null;
                }
                $i['href'] = ! empty($i['external']) ? t_url('') : t_url($i['url']);
                $i['target'] = ! empty($i['external']) ? '_blank' : null;
                return $i;
            }, $g['items'])));
            if ($g['items']) {
                $groups[] = $g;
            }
        }
        return $groups;
    }
}
