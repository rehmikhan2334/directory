<?php
// Simple brand illustrations (inline SVG, colours follow the theme). illo('search'|'compare'|'contact'|'faq'|'shield'|'team'|'mail'|'map')
function illo($name, $class = 'illo')
{
    $teal = 'var(--primary)';
    $ink = '#14213D';
    $ember = 'var(--accent)';
    $mist = '#E6F2F1';
    $sea = '#7FD3CC';
    $o = '<svg class="' . e($class) . '" viewBox="0 0 240 180" role="img" aria-hidden="true" focusable="false">';
    // soft backdrop blob shared by all
    $o .= '<path d="M40 120c-18-40 8-86 60-92 44-5 92 10 104 50 12 42-22 78-70 80-40 2-80-2-94-38z" fill="' . $mist . '"/>';
    switch ($name) {
        case 'search':
            $o .= '<rect x="44" y="52" width="120" height="34" rx="17" fill="#fff" stroke="' . $sea . '" stroke-width="2"/>'
                . '<rect x="58" y="65" width="62" height="8" rx="4" fill="' . $mist . '"/>'
                . '<circle cx="150" cy="69" r="11" fill="' . $ember . '"/><circle cx="148.5" cy="67.5" r="4" fill="none" stroke="#fff" stroke-width="2"/><path d="M151.5 70.5l3 3" stroke="#fff" stroke-width="2" stroke-linecap="round"/>'
                . '<rect x="62" y="98" width="96" height="44" rx="10" fill="#fff"/><circle cx="80" cy="120" r="10" fill="' . $sea . '"/><rect x="96" y="112" width="46" height="6" rx="3" fill="' . $ink . '" opacity=".75"/><rect x="96" y="123" width="32" height="5" rx="2.5" fill="' . $ink . '" opacity=".25"/>'
                . '<circle cx="186" cy="44" r="6" fill="' . $ember . '" opacity=".35"/><circle cx="34" cy="70" r="4" fill="' . $teal . '" opacity=".4"/>';
            break;
        case 'compare':
            $o .= '<rect x="40" y="46" width="72" height="96" rx="12" fill="#fff"/><rect x="128" y="36" width="72" height="106" rx="12" fill="#fff" stroke="' . $ember . '" stroke-width="2.5"/>'
                . '<circle cx="76" cy="72" r="12" fill="' . $sea . '"/><rect x="56" y="94" width="40" height="6" rx="3" fill="' . $ink . '" opacity=".7"/><rect x="60" y="106" width="32" height="5" rx="2.5" fill="' . $ink . '" opacity=".2"/><rect x="56" y="120" width="40" height="10" rx="5" fill="' . $mist . '"/>'
                . '<circle cx="164" cy="64" r="12" fill="' . $teal . '"/><rect x="144" y="86" width="40" height="6" rx="3" fill="' . $ink . '" opacity=".7"/><rect x="148" y="98" width="32" height="5" rx="2.5" fill="' . $ink . '" opacity=".2"/><rect x="144" y="114" width="40" height="12" rx="6" fill="' . $ember . '"/>'
                . '<circle cx="196" cy="40" r="10" fill="' . $ember . '"/><path d="M191 40l3.5 3.5 6-7" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>';
            break;
        case 'contact':
        case 'mail':
            $o .= '<rect x="56" y="54" width="128" height="84" rx="12" fill="#fff"/><path d="M60 60l60 42 60-42" fill="none" stroke="' . $teal . '" stroke-width="3" stroke-linejoin="round"/>'
                . '<path d="M150 30h48a10 10 0 0 1 10 10v22a10 10 0 0 1-10 10h-30l-12 10v-10h-6a10 10 0 0 1-10-10V40a10 10 0 0 1 10-10z" fill="' . $ember . '"/>'
                . '<circle cx="164" cy="51" r="3" fill="#fff"/><circle cx="174" cy="51" r="3" fill="#fff"/><circle cx="184" cy="51" r="3" fill="#fff"/>'
                . '<circle cx="40" cy="58" r="5" fill="' . $sea . '"/>';
            break;
        case 'faq':
            $o .= '<path d="M52 44h88a12 12 0 0 1 12 12v32a12 12 0 0 1-12 12H84l-18 14v-14H52a12 12 0 0 1-12-12V56a12 12 0 0 1 12-12z" fill="#fff"/>'
                . '<text x="96" y="84" text-anchor="middle" font-size="40" font-weight="800" fill="' . $teal . '" font-family="system-ui, sans-serif">?</text>'
                . '<path d="M126 92h66a12 12 0 0 1 12 12v24a12 12 0 0 1-12 12h-6v14l-18-14h-42a12 12 0 0 1-12-12v-24a12 12 0 0 1 12-12z" fill="' . $ember . '"/>'
                . '<path d="M144 117l9 9 18-18" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>'
                . '<circle cx="200" cy="54" r="5" fill="' . $sea . '"/><circle cx="34" cy="128" r="4" fill="' . $teal . '" opacity=".4"/>';
            break;
        case 'shield':
            $o .= '<path d="M120 30l52 18v34c0 34-22 56-52 68-30-12-52-34-52-68V48z" fill="#fff" stroke="' . $teal . '" stroke-width="3"/>'
                . '<path d="M120 46l36 12v24c0 24-15 40-36 49-21-9-36-25-36-49V58z" fill="' . $teal . '"/>'
                . '<path d="M104 88l11 11 22-24" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>'
                . '<circle cx="188" cy="50" r="7" fill="' . $ember . '"/><circle cx="50" cy="60" r="5" fill="' . $sea . '"/>';
            break;
        case 'team':
            $o .= '<circle cx="86" cy="76" r="20" fill="' . $sea . '"/><path d="M52 138c0-22 16-36 34-36s34 14 34 36z" fill="' . $teal . '"/>'
                . '<circle cx="152" cy="70" r="22" fill="#fff"/><circle cx="152" cy="70" r="16" fill="' . $ember . '"/><path d="M114 140c0-24 18-40 38-40s38 16 38 40z" fill="' . $ink . '"/>'
                . '<path d="M118 40c4-8 16-8 18 0 2-8 14-8 18 0 4 10-18 22-18 22s-22-12-18-22z" fill="' . $ember . '"/>';
            break;
        default: // map
            $o .= '<path d="M40 60l50-16 60 16 50-16v86l-50 16-60-16-50 16z" fill="#fff"/><path d="M90 44v86M150 60v86" stroke="' . $mist . '" stroke-width="3"/>'
                . '<path d="M120 56c-13 0-22 9-22 21 0 17 22 37 22 37s22-20 22-37c0-12-9-21-22-21z" fill="' . $ember . '"/><circle cx="120" cy="77" r="8" fill="#fff"/>'
                . '<circle cx="70" cy="104" r="6" fill="' . $teal . '"/><circle cx="178" cy="96" r="6" fill="' . $teal . '"/>';
    }
    return $o . '</svg>';
}
