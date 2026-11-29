@php
$i = [
 'dashboard' => 'M3 13h8V3H3zm0 8h8v-6H3zm10 0h8V11h-8zm0-18v6h8V3z',
 'posts' => 'M4 4h16v2H4zm0 4h10v2H4zm0 4h16v2H4zm0 4h10v2H4z',
 'plus' => 'M11 5h2v6h6v2h-6v6h-2v-6H5v-2h6z',
 'folder' => 'M3 6a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z',
 'tag' => 'M3 3h8l10 10-8 8L3 11zm4 3a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3z',
 'image' => 'M4 5h16v14H4zm2 12h12l-4-5-3 4-2-2zM8 8a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3z',
 'chat' => 'M4 4h16v12H8l-4 4z',
 'page' => 'M6 2h9l5 5v15H6zm8 1v5h5',
 'layout' => 'M3 3h18v6H3zm0 8h8v10H3zm10 0h8v10h-8z',
 'menu' => 'M3 6h18v2H3zm0 5h18v2H3zm0 5h18v2H3z',
 'brush' => 'M20 3l1 1-9 9-2-2zM9 12l3 3c0 3-2 6-8 6 2-2 1-6 5-9z',
 'megaphone' => 'M3 10v4h3l6 4V6L6 10zm13-2v8a4 4 0 0 0 0-8z',
 'grid' => 'M3 3h8v8H3zm10 0h8v8h-8zM3 13h8v8H3zm10 0h8v8h-8z',
 'chart' => 'M4 20V10h3v10zm6 0V4h3v16zm6 0v-7h3v7z',
 'users' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm-7 9c0-4 3-6 7-6s7 2 7 6zm15-9a3 3 0 1 0 0-6v6zm1 3c2 .5 4 2 4 6h-3c0-2.5-.5-4.5-1-6z',
 'inbox' => 'M3 4h18v16H3zm0 9h5l2 3h4l2-3h5',
 'mail' => 'M3 5h18v14H3zm1 1l8 7 8-7',
 'send' => 'M2 21l21-9L2 3v7l15 2-15 2z',
 'gear' => 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zm9 4l-2-1 .5-2.5-2-2L15 7l-1-2h-4L9 7l-2.5-.5-2 2L5 11l-2 1 2 1-.5 2.5 2 2L9 17l1 2h4l1-2 2.5.5 2-2L19 13z',
 'list' => 'M4 5h2v2H4zm4 0h12v2H8zM4 11h2v2H4zm4 0h12v2H8zm-4 6h2v2H4zm4 0h12v2H8z',
 'server' => 'M3 4h18v6H3zm0 10h18v6H3zM6 6.5h2v1H6zm0 10h2v1H6z',
];
@endphp
<svg class="ico" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="{{ $i[$n] ?? $i['list'] }}"/></svg>
