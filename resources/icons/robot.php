<?php

/*
 * Bagian robot halaman error yang berbeda per kode; badan dan kepalanya ada di components/error/robot.blade.php.
 * antena: null berarti antena biasa, '' berarti tanpa antena. hias: [kedalaman, gambar, kelas, gaya].
 */
return [
    '403' => [
        'muka' => '<path d="M143 173l20 7M217 173l-20 7" fill="none" stroke="#d9f99d" stroke-width="5.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M171 214q9-9 18 0" fill="none" stroke="#d9f99d" stroke-width="5.5" stroke-linecap="round" stroke-linejoin="round"/>',
        'mata' => '<g class="kedip"><ellipse cx="156" cy="194" rx="9" ry="11" fill="url(#g-mat)"/><circle cx="153" cy="190" r="3" fill="#fff"/></g><g class="kedip"><ellipse cx="204" cy="194" rx="9" ry="11" fill="url(#g-mat)"/><circle cx="201" cy="190" r="3" fill="#fff"/></g>',
        'tangan' => '<path d="M142 254q-28 0-32-12" fill="none" stroke="#334155" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/><g transform="translate(-2 -3)"><path d="M142 254q-28 0-32-12" fill="none" stroke="#8292a8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g><circle cx="108" cy="240" r="10" fill="url(#g-lim)"/><path d="M218 254q28 2 40 8" fill="none" stroke="#334155" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/><g transform="translate(-2 -3)"><path d="M218 254q28 2 40 8" fill="none" stroke="#8292a8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g><circle cx="264" cy="264" r="10" fill="url(#g-lim)"/>',
        'topi' => '',
        'alat' => '<path d="M280 300v-40" stroke="#64748b" stroke-width="9" stroke-linecap="round"/><path d="M278 298v-36" stroke="#cbd5e1" stroke-width="3" stroke-linecap="round"/><circle cx="281" cy="228" r="40" fill="#7f1212"/><circle cx="279" cy="225" r="39" fill="url(#g-mrh)"/><circle cx="279" cy="225" r="32" fill="none" stroke="#fff" stroke-width="3" opacity=".55"/><rect x="256" y="218" width="46" height="15" rx="7.500" fill="#fff"/><circle cx="270" cy="270" r="11" fill="url(#g-lim)"/>',
        'antena' => null,
        'hias' => [
        ],
    ],
    '404' => [
        'muka' => '<ellipse cx="164" cy="211" rx="5" ry="6" fill="#d9f99d"/>',
        'mata' => '<g class="kedip"><ellipse cx="150" cy="190" rx="9" ry="11" fill="url(#g-mat)"/><circle cx="147" cy="186" r="3" fill="#fff"/></g>',
        'tangan' => '<path d="M142 254q-22 4-25 22" fill="none" stroke="#334155" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/><g transform="translate(-2 -3)"><path d="M142 254q-22 4-25 22" fill="none" stroke="#8292a8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g><circle cx="116" cy="280" r="10" fill="url(#g-lim)"/><path d="M218 256q36 2 36-20" fill="none" stroke="#334155" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/><g transform="translate(-2 -3)"><path d="M218 256q36 2 36-20" fill="none" stroke="#8292a8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g><circle cx="254" cy="240" r="10" fill="url(#g-lim)"/>',
        'topi' => '',
        'alat' => '<path d="M230 214l25 27" stroke="#92400e" stroke-width="15" stroke-linecap="round"/><path d="M229 212l24 26" stroke="#fbbf24" stroke-width="8" stroke-linecap="round"/><circle cx="208" cy="189" r="33" fill="#1d3a63"/><circle cx="208" cy="189" r="33" fill="#7dd3fc" opacity=".3"/><g ><ellipse cx="208" cy="190" rx="12" ry="14" fill="url(#g-mat)"/><circle cx="204" cy="185" r="4.4" fill="#fff"/><circle cx="212" cy="196" r="2.2" fill="#fff"/></g><circle cx="208" cy="189" r="33" fill="none" stroke="#64748b" stroke-width="9"/><circle cx="207" cy="188" r="33" fill="none" stroke="#f1f5f9" stroke-width="4"/><path d="M188 178q5-12 17-14" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" opacity=".85"/><circle cx="254" cy="243" r="11" fill="url(#g-lim)"/>',
        'antena' => null,
        'hias' => [
            [76, '<text x="70" y="163" class="huruf" style="font-size:58px;fill:#fff;stroke:#fff;stroke-width:8px">?</text><text x="70" y="160" class="huruf" style="font-size:58px">?</text>', 'hias', ''],
        ],
    ],
    '419' => [
        'muka' => '<path d="M146 194q10 9 20 0" fill="none" stroke="#d9f99d" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/><path d="M194 194q10 9 20 0" fill="none" stroke="#d9f99d" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/><ellipse cx="180" cy="211" rx="6.5" ry="4.5" fill="#d9f99d"/>',
        'mata' => '',
        'tangan' => '<path d="M142 254q-22 4-25 22" fill="none" stroke="#334155" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/><g transform="translate(-2 -3)"><path d="M142 254q-22 4-25 22" fill="none" stroke="#8292a8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g><circle cx="116" cy="280" r="10" fill="url(#g-lim)"/><path d="M218 254q22 4 25 22" fill="none" stroke="#334155" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/><g transform="translate(-2 -3)"><path d="M218 254q22 4 25 22" fill="none" stroke="#8292a8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g><circle cx="244" cy="280" r="10" fill="url(#g-lim)"/>',
        'topi' => '<path d="M112 150q12-50 70-52 58 2 88 52 6 18-8 20-34-26-54-24z" fill="url(#g-ung)"/><path d="M150 112q14-8 30-8" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" opacity=".5"/><path d="M110 156q70-32 140 0" stroke="#94a3b8" stroke-width="21" stroke-linecap="round" fill="none"/><path d="M110 153q70-32 140 0" stroke="#fff" stroke-width="18" stroke-linecap="round" fill="none"/><circle cx="270" cy="170" r="16" fill="url(#g-put)"/>',
        'alat' => '',
        'antena' => '',
        'hias' => [
            [70, '<text x="286" y="143" class="huruf" style="font-size:26px;fill:#fff;stroke:#fff;stroke-width:8px">z</text><text x="286" y="140" class="huruf" style="font-size:26px">z</text>', 'pudar', ''],
            [80, '<text x="308" y="117" class="huruf" style="font-size:38px;fill:#fff;stroke:#fff;stroke-width:8px">z</text><text x="308" y="114" class="huruf" style="font-size:38px">z</text>', 'pudar', 'animation-delay:-.9s'],
        ],
    ],
    '429' => [
        'muka' => '<path d="M148 182l14 8-14 8" fill="none" stroke="#d9f99d" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/><path d="M212 182l-14 8 14 8" fill="none" stroke="#d9f99d" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/><path d="M165 211q5-7 10 0t10 0 10 0" fill="none" stroke="#d9f99d" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>',
        'mata' => '',
        'tangan' => '<path d="M142 254q-28-4-36-26" fill="none" stroke="#334155" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/><g transform="translate(-2 -3)"><path d="M142 254q-28-4-36-26" fill="none" stroke="#8292a8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g><circle cx="105" cy="226" r="10" fill="url(#g-lim)"/><path d="M218 254q28 2 38-6" fill="none" stroke="#334155" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/><g transform="translate(-2 -3)"><path d="M218 254q28 2 38-6" fill="none" stroke="#8292a8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g><circle cx="258" cy="246" r="10" fill="url(#g-lim)"/>',
        'topi' => '',
        'alat' => '<path d="M284 196v-14" stroke="#64748b" stroke-width="9"/><rect x="272" y="173" width="24" height="10" rx="5" fill="url(#g-mrh)"/><circle cx="286" cy="230" r="35" fill="#536276"/><circle cx="284" cy="228" r="34" fill="url(#g-baj)"/><circle cx="284" cy="228" r="26" fill="#fff"/><path d="M284 228v-26a26 26 0 0 1 23 38z" fill="#fde68a"/><circle cx="284" cy="228" r="4.500" fill="#334155"/><circle cx="261" cy="252" r="11" fill="url(#g-lim)"/>',
        'antena' => null,
        'hias' => [
            [66, '<path d="M284 228v-19" stroke="#dc2626" stroke-width="5" stroke-linecap="round"/><circle cx="284" cy="228" r="4.5" fill="#334155"/>', 'jarum', ''],
            [70, '<g transform="translate(84 148) scale(1.1)"><path d="M0-11q9 11 9 17a9 9 0 0 1-18 0q0-6 9-17z" fill="url(#g-air)"/></g>', 'jatuh', 'animation-delay:-0s'],
            [70, '<g transform="translate(62 176) scale(0.8)"><path d="M0-11q9 11 9 17a9 9 0 0 1-18 0q0-6 9-17z" fill="url(#g-air)"/></g>', 'jatuh', 'animation-delay:-0.9s'],
        ],
    ],
    'senang' => [
        'muka' => '<path d="M146 195q10 -15 20 0" fill="none" stroke="#d9f99d" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/><path d="M194 195q10 -15 20 0" fill="none" stroke="#d9f99d" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/><path d="M167 205h26q-1 17-13 17t-13-17z" fill="#d9f99d"/><path d="M173 217q7-6 14 0-2 5-7 5t-7-5z" fill="#ff7a98"/>',
        'mata' => '',
        'tangan' => '<path d="M142 254q-34-4-40-32" fill="none" stroke="#334155" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/><g transform="translate(-2 -3)"><path d="M142 254q-34-4-40-32" fill="none" stroke="#8292a8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g><circle cx="101" cy="220" r="10" fill="url(#g-lim)"/><path d="M218 254q34-4 40-32" fill="none" stroke="#334155" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/><g transform="translate(-2 -3)"><path d="M218 254q34-4 40-32" fill="none" stroke="#8292a8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g><circle cx="259" cy="220" r="10" fill="url(#g-lim)"/>',
        'topi' => '',
        'alat' => '',
        'antena' => null,
        'hias' => [
            [76, '<path transform="translate(66 160) scale(1.1)" d="M0-15q2.5 12.500 15 15-12.500 2.500-15 15-2.500-12.500-15-15 12.500-2.500 15-15z" fill="url(#g-kng)"/>', 'pudar', 'animation-delay:-0s'],
            [76, '<path transform="translate(298 164) scale(1.3)" d="M0-15q2.5 12.500 15 15-12.500 2.500-15 15-2.500-12.500-15-15 12.500-2.500 15-15z" fill="url(#g-kng)"/>', 'pudar', 'animation-delay:-0.6s'],
            [76, '<path transform="translate(276 122) scale(0.7)" d="M0-15q2.5 12.500 15 15-12.500 2.500-15 15-2.500-12.500-15-15 12.500-2.500 15-15z" fill="url(#g-kng)"/>', 'pudar', 'animation-delay:-1.2s'],
        ],
    ],
    '500' => [
        'muka' => '<path d="M165 211q5-7 10 0t10 0 10 0" fill="none" stroke="#d9f99d" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>',
        'mata' => '<g class="kedip"><ellipse cx="156" cy="190" rx="12" ry="14" fill="url(#g-mat)"/><circle cx="152" cy="185" r="4.4" fill="#fff"/><circle cx="160" cy="196" r="2.2" fill="#fff"/></g><g class="kedip"><ellipse cx="204" cy="190" rx="12" ry="14" fill="url(#g-mat)"/><circle cx="200" cy="185" r="4.4" fill="#fff"/><circle cx="208" cy="196" r="2.2" fill="#fff"/></g>',
        'tangan' => '<path d="M142 254q-22 4-25 22" fill="none" stroke="#334155" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/><g transform="translate(-2 -3)"><path d="M142 254q-22 4-25 22" fill="none" stroke="#8292a8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g><circle cx="116" cy="280" r="10" fill="url(#g-lim)"/><path d="M218 254q22 4 25 22" fill="none" stroke="#334155" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/><g transform="translate(-2 -3)"><path d="M218 254q22 4 25 22" fill="none" stroke="#8292a8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g><circle cx="244" cy="280" r="10" fill="url(#g-lim)"/>',
        'topi' => '<g transform="rotate(26 224 150)"><rect x="198" y="142" width="50" height="20" rx="10" fill="#d99a68"/><rect x="198" y="140" width="50" height="20" rx="10" fill="#fcd0a4"/><rect x="214" y="140" width="18" height="20" fill="#f3b27e"/><path d="M219 146h.1M227 146h.1M219 154h.1M227 154h.1" stroke="#a86a3c" stroke-width="3" stroke-linecap="round"/></g>',
        'alat' => '<g transform="translate(296 292)"><path d="M0-13l12 6.500v13l-12 6.500-12-6.500v-13z" fill="#536276" transform="translate(2 3)"/><path d="M0-13l12 6.500v13l-12 6.500-12-6.500v-13z" fill="url(#g-baj)"/><circle r="5" fill="#334155"/></g>',
        'antena' => '<path d="M180 142l-9-6 18-7-18-7 16-6" fill="none" stroke="#64748b" stroke-width="5.5" stroke-linecap="round" stroke-linejoin="round"/><circle class="bola" cx="192" cy="108" r="11"/><circle cx="188" cy="104" r="3.400" fill="#fff" opacity=".85"/>',
        'hias' => [
            [76, '<circle cx="226" cy="110" r="12" fill="#aab6c6"/>', 'asap', 'animation-delay:-0s'],
            [76, '<circle cx="244" cy="98" r="16" fill="#aab6c6"/>', 'asap', 'animation-delay:-0.9s'],
            [76, '<circle cx="264" cy="108" r="11" fill="#aab6c6"/>', 'asap', 'animation-delay:-1.7s'],
            [70, '<g transform="translate(146 216) scale(0.75)"><path d="M0-11q9 11 9 17a9 9 0 0 1-18 0q0-6 9-17z" fill="url(#g-air)"/></g>', 'jatuh', 'animation-delay:-0s'],
            [70, '<g transform="translate(214 216) scale(0.75)"><path d="M0-11q9 11 9 17a9 9 0 0 1-18 0q0-6 9-17z" fill="url(#g-air)"/></g>', 'jatuh', 'animation-delay:-0.9s'],
        ],
    ],
    '503' => [
        'muka' => '<path d="M146 199q10 -15 20 0" fill="none" stroke="#d9f99d" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/><path d="M194 199q10 -15 20 0" fill="none" stroke="#d9f99d" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/><path d="M167 205h26q-1 17-13 17t-13-17z" fill="#d9f99d"/><path d="M173 217q7-6 14 0-2 5-7 5t-7-5z" fill="#ff7a98"/>',
        'mata' => '',
        'tangan' => '<path d="M142 254q-22 4-25 22" fill="none" stroke="#334155" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/><g transform="translate(-2 -3)"><path d="M142 254q-22 4-25 22" fill="none" stroke="#8292a8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g><circle cx="116" cy="280" r="10" fill="url(#g-lim)"/><path d="M218 254q30 2 42-10" fill="none" stroke="#334155" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/><g transform="translate(-2 -3)"><path d="M218 254q30 2 42-10" fill="none" stroke="#8292a8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></g><circle cx="262" cy="240" r="10" fill="url(#g-lim)"/>',
        'topi' => '<path d="M118 150q4-54 62-54t62 54z" fill="url(#g-kng)"/><path d="M167 98q13-5 26 0v44h-26z" fill="#fff3b0" opacity=".8"/><path d="M136 126q6-16 20-20" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" opacity=".7"/><rect x="98" y="145" width="164" height="17" rx="8.500" fill="#a85a06"/><rect x="98" y="141" width="164" height="16" rx="8" fill="#ffc02e"/><rect x="108" y="143" width="90" height="4" rx="2" fill="#fff" opacity=".6"/>',
        'alat' => '<path d="M268 272v-50" stroke="#536276" stroke-width="19" stroke-linecap="round"/><path d="M266 270v-50" stroke="#dbe3ec" stroke-width="12" stroke-linecap="round"/><path d="M245 190a24 24 0 0 0 45 0l-4-16-10 12h-17l-10-12z" fill="#536276" transform="translate(2 13)"/><path d="M245 190a24 24 0 0 0 45 0l-4-16-10 12h-17l-10-12z" fill="url(#g-baj)" transform="translate(-1 10)"/><circle cx="264" cy="243" r="12" fill="url(#g-lim)"/>',
        'antena' => '',
        'hias' => [
            [76, '<path transform="translate(70 170) scale(1)" d="M0-15q2.5 12.500 15 15-12.500 2.500-15 15-2.500-12.500-15-15 12.500-2.500 15-15z" fill="url(#g-kng)"/>', 'pudar', 'animation-delay:-0s'],
        ],
    ],
];
