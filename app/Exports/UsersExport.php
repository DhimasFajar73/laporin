<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class UsersExport implements
    FromQuery,
    WithHeadings,
    WithMapping,
    ShouldAutoSize,
    WithColumnFormatting,
    WithColumnWidths,
    WithStyles,
    WithEvents
{
    protected string $search;

    protected $roleId;

    protected $status;


    /*
    |--------------------------------------------------------------------------
    | Constructor
    |--------------------------------------------------------------------------
    */

    public function __construct(
        string $search = '',
        $roleId = null,
        $status = null
    ) {
        $this->search =
            trim($search);

        $this->roleId =
            $roleId;

        $this->status =
            $status;
    }


    /*
    |--------------------------------------------------------------------------
    | Query
    |--------------------------------------------------------------------------
    */

    public function query(): Builder
    {
        return User::withTrashed()
            ->with('role')

            /*
            |--------------------------------------------------------------------------
            | Search
            |--------------------------------------------------------------------------
            */

            ->when(
                $this->search !== '',
                function ($query) {

                    $search =
                        $this->search;

                    $query->where(
                        function ($q) use ($search) {

                            $q->where(
                                'nik',
                                'like',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'nama_user',
                                'like',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'email',
                                'like',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'nomor_telepon',
                                'like',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'kota_lahir',
                                'like',
                                "%{$search}%"
                            )

                            ->orWhereHas(
                                'role',
                                function ($roleQuery) use ($search) {

                                    $roleQuery->where(
                                        'nama_role',
                                        'like',
                                        "%{$search}%"
                                    );
                                }
                            );
                        }
                    );
                }
            )

            /*
            |--------------------------------------------------------------------------
            | Filter Role
            |--------------------------------------------------------------------------
            */

            ->when(
                $this->roleId !== null &&
                $this->roleId !== '',
                function ($query) {

                    $query->where(
                        'id_role',
                        $this->roleId
                    );
                }
            )

            /*
            |--------------------------------------------------------------------------
            | Filter Status
            |--------------------------------------------------------------------------
            */

            ->when(
                $this->status === 'aktif',
                function ($query) {

                    $query->where(
                        'status_aktif',
                        true
                    );
                }
            )

            ->when(
                $this->status === 'nonaktif',
                function ($query) {

                    $query->where(
                        'status_aktif',
                        false
                    );
                }
            )

            /*
            |--------------------------------------------------------------------------
            | Urutan
            |--------------------------------------------------------------------------
            */

            ->orderByDesc(
                'status_aktif'
            )

            ->orderBy(
                'nama_user'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Headings
    |--------------------------------------------------------------------------
    */

    public function headings(): array
    {
        return [

            'NIK',

            'Nama User',

            'Email',

            'Role',

            'Nomor Telepon',

            'Tanggal Lahir',

            'Kota Lahir',

            'Password',

            'Tanggal Join',

            'Tanggal Berakhir Join',

            'Status',

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Mapping
    |--------------------------------------------------------------------------
    */

    public function map(
        $user
    ): array {

        return [

            /*
            |--------------------------------------------------------------------------
            | NIK
            |--------------------------------------------------------------------------
            */

            $user->nik,


            /*
            |--------------------------------------------------------------------------
            | Nama User
            |--------------------------------------------------------------------------
            */

            $user->nama_user,


            /*
            |--------------------------------------------------------------------------
            | Email
            |--------------------------------------------------------------------------
            */

            $user->email,


            /*
            |--------------------------------------------------------------------------
            | Role
            |--------------------------------------------------------------------------
            */

            $user->role?->nama_role
                ?? '',


            /*
            |--------------------------------------------------------------------------
            | Nomor Telepon
            |--------------------------------------------------------------------------
            */

            $user->nomor_telepon,


            /*
            |--------------------------------------------------------------------------
            | Tanggal Lahir
            |--------------------------------------------------------------------------
            */

            $user->tanggal_lahir
                ? $user->tanggal_lahir->format('Y-m-d')
                : '',


            /*
            |--------------------------------------------------------------------------
            | Kota Lahir
            |--------------------------------------------------------------------------
            */

            $user->kota_lahir,


            /*
            |--------------------------------------------------------------------------
            | Password
            |--------------------------------------------------------------------------
            |
            | Password sengaja dikosongkan.
            |
            */

            '',


            /*
            |--------------------------------------------------------------------------
            | Tanggal Join
            |--------------------------------------------------------------------------
            */

            $user->tanggal_join
                ? $user->tanggal_join->format('Y-m-d')
                : '',


            /*
            |--------------------------------------------------------------------------
            | Tanggal Berakhir Join
            |--------------------------------------------------------------------------
            */

            $user->tanggal_berakhir_join
                ? $user->tanggal_berakhir_join->format('Y-m-d')
                : '',


            /*
            |--------------------------------------------------------------------------
            | Status
            |--------------------------------------------------------------------------
            */

            $user->status_aktif
                ? 'Aktif'
                : 'Nonaktif',

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Column Formats
    |--------------------------------------------------------------------------
    */

    public function columnFormats(): array
    {
        return [

            /*
            |--------------------------------------------------------------------------
            | NIK sebagai teks
            |--------------------------------------------------------------------------
            */

            'A' => '@',


            /*
            |--------------------------------------------------------------------------
            | Nomor Telepon sebagai teks
            |--------------------------------------------------------------------------
            */

            'E' => '@',


            /*
            |--------------------------------------------------------------------------
            | Tanggal
            |--------------------------------------------------------------------------
            */

            'F' => 'dd-mm-yyyy',

            'I' => 'dd-mm-yyyy',

            'J' => 'dd-mm-yyyy',

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Column Widths
    |--------------------------------------------------------------------------
    */

    public function columnWidths(): array
    {
        return [

            'A' => 16,

            'B' => 25,

            'C' => 30,

            'D' => 24,

            'E' => 20,

            'F' => 17,

            'G' => 18,

            'H' => 22,

            'I' => 17,

            'J' => 22,

            'K' => 14,

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Styles
    |--------------------------------------------------------------------------
    */

    public function styles(
        Worksheet $sheet
    ): array {

        return [

            /*
            |--------------------------------------------------------------------------
            | Header
            |--------------------------------------------------------------------------
            */

            1 => [

                'font' => [

                    'bold' => true,

                    'size' => 11,

                    'color' => [

                        'rgb' =>
                            'FFFFFF',

                    ],

                ],

                'fill' => [

                    'fillType' =>
                        Fill::FILL_SOLID,

                    'startColor' => [

                        'rgb' =>
                            '198754',

                    ],

                ],

                'alignment' => [

                    'horizontal' =>
                        Alignment::HORIZONTAL_CENTER,

                    'vertical' =>
                        Alignment::VERTICAL_CENTER,

                    'wrapText' =>
                        true,

                ],

                'borders' => [

                    'allBorders' => [

                        'borderStyle' =>
                            Border::BORDER_THIN,

                        'color' => [

                            'rgb' =>
                                'D1D5DB',

                        ],

                    ],

                ],

            ],

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Events
    |--------------------------------------------------------------------------
    */

    public function registerEvents(): array
    {
        return [

            AfterSheet::class => function (
                AfterSheet $event
            ) {

                $sheet =
                    $event
                        ->sheet
                        ->getDelegate();


                /*
                |--------------------------------------------------------------------------
                | Last Row
                |--------------------------------------------------------------------------
                */

                $lastRow =
                    $sheet->getHighestRow();


                /*
                |--------------------------------------------------------------------------
                | Range
                |--------------------------------------------------------------------------
                */

                $fullRange =
                    'A1:K' .
                    $lastRow;


                /*
                |--------------------------------------------------------------------------
                | Vertical Alignment
                |--------------------------------------------------------------------------
                */

                $sheet
                    ->getStyle(
                        $fullRange
                    )
                    ->getAlignment()
                    ->setVertical(
                        Alignment::VERTICAL_CENTER
                    );


                /*
                |--------------------------------------------------------------------------
                | Body Border
                |--------------------------------------------------------------------------
                */

                if (
                    $lastRow >= 2
                ) {

                    $sheet
                        ->getStyle(
                            'A2:K' .
                            $lastRow
                        )
                        ->getBorders()
                        ->getAllBorders()
                        ->setBorderStyle(
                            Border::BORDER_HAIR
                        )
                        ->getColor()
                        ->setRGB(
                            'D9E1E5'
                        );
                }


                /*
                |--------------------------------------------------------------------------
                | Zebra Rows
                |--------------------------------------------------------------------------
                */

                if (
                    $lastRow >= 2
                ) {

                    for (
                        $row = 2;
                        $row <= $lastRow;
                        $row++
                    ) {

                        if (
                            $row % 2 === 0
                        ) {

                            $sheet
                                ->getStyle(
                                    'A' .
                                    $row .
                                    ':K' .
                                    $row
                                )
                                ->getFill()
                                ->setFillType(
                                    Fill::FILL_SOLID
                                )
                                ->getStartColor()
                                ->setRGB(
                                    'F8FAFC'
                                );
                        }
                    }
                }


                /*
                |--------------------------------------------------------------------------
                | Header Height
                |--------------------------------------------------------------------------
                */

                $sheet
                    ->getRowDimension(1)
                    ->setRowHeight(
                        32
                    );


                /*
                |--------------------------------------------------------------------------
                | Body Height
                |--------------------------------------------------------------------------
                */

                if (
                    $lastRow >= 2
                ) {

                    for (
                        $row = 2;
                        $row <= $lastRow;
                        $row++
                    ) {

                        $sheet
                            ->getRowDimension(
                                $row
                            )
                            ->setRowHeight(
                                22
                            );
                    }
                }


                /*
                |--------------------------------------------------------------------------
                | Header Alignment
                |--------------------------------------------------------------------------
                */

                $sheet
                    ->getStyle(
                        'A1:K1'
                    )
                    ->getAlignment()
                    ->setHorizontal(
                        Alignment::HORIZONTAL_CENTER
                    );


                /*
                |--------------------------------------------------------------------------
                | Body Alignment
                |--------------------------------------------------------------------------
                */

                if (
                    $lastRow >= 2
                ) {

                    /*
                    | NIK
                    */
                    $sheet
                        ->getStyle(
                            'A2:A' .
                            $lastRow
                        )
                        ->getAlignment()
                        ->setHorizontal(
                            Alignment::HORIZONTAL_CENTER
                        );


                    /*
                    | Role
                    */
                    $sheet
                        ->getStyle(
                            'D2:D' .
                            $lastRow
                        )
                        ->getAlignment()
                        ->setHorizontal(
                            Alignment::HORIZONTAL_CENTER
                        );


                    /*
                    | Nomor Telepon
                    */
                    $sheet
                        ->getStyle(
                            'E2:E' .
                            $lastRow
                        )
                        ->getAlignment()
                        ->setHorizontal(
                            Alignment::HORIZONTAL_CENTER
                        );


                    /*
                    | Tanggal Lahir
                    */
                    $sheet
                        ->getStyle(
                            'F2:F' .
                            $lastRow
                        )
                        ->getAlignment()
                        ->setHorizontal(
                            Alignment::HORIZONTAL_CENTER
                        );


                    /*
                    | Password
                    */
                    $sheet
                        ->getStyle(
                            'H2:H' .
                            $lastRow
                        )
                        ->getAlignment()
                        ->setHorizontal(
                            Alignment::HORIZONTAL_CENTER
                        );


                    /*
                    | Tanggal Join
                    */
                    $sheet
                        ->getStyle(
                            'I2:J' .
                            $lastRow
                        )
                        ->getAlignment()
                        ->setHorizontal(
                            Alignment::HORIZONTAL_CENTER
                        );


                    /*
                    | Status
                    */
                    $sheet
                        ->getStyle(
                            'K2:K' .
                            $lastRow
                        )
                        ->getAlignment()
                        ->setHorizontal(
                            Alignment::HORIZONTAL_CENTER
                        );
                }


                /*
                |--------------------------------------------------------------------------
                | Wrap Text
                |--------------------------------------------------------------------------
                */

                if (
                    $lastRow >= 2
                ) {

                    $sheet
                        ->getStyle(
                            'A2:K' .
                            $lastRow
                        )
                        ->getAlignment()
                        ->setWrapText(
                            true
                        );
                }


                /*
                |--------------------------------------------------------------------------
                | Auto Filter
                |--------------------------------------------------------------------------
                */

                $sheet
                    ->setAutoFilter(
                        'A1:K' .
                        $lastRow
                    );


                /*
                |--------------------------------------------------------------------------
                | Freeze Header
                |--------------------------------------------------------------------------
                */

                $sheet
                    ->freezePane(
                        'A2'
                    );


                /*
                |--------------------------------------------------------------------------
                | Tab Color
                |--------------------------------------------------------------------------
                */

                $sheet
                    ->getTabColor()
                    ->setRGB(
                        '198754'
                    );


                /*
                |--------------------------------------------------------------------------
                | Print Orientation
                |--------------------------------------------------------------------------
                */

                $sheet
                    ->getPageSetup()
                    ->setOrientation(
                        PageSetup::ORIENTATION_LANDSCAPE
                    );


                /*
                |--------------------------------------------------------------------------
                | Print Width
                |--------------------------------------------------------------------------
                */

                $sheet
                    ->getPageSetup()
                    ->setFitToWidth(
                        1
                    );


                /*
                |--------------------------------------------------------------------------
                | Print Height
                |--------------------------------------------------------------------------
                */

                $sheet
                    ->getPageSetup()
                    ->setFitToHeight(
                        0
                    );

            },

        ];
    }
}