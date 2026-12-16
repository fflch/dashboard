<?php

namespace App\Exports;

use App\Models\Login;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/** Logins de uma pessoa, um por linha */
class LoginsExport extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithCustomValueBinder, WithHeadings, WithMapping
{
    public function __construct(private string $nome, private Collection $logins)
    {
    }

    public function collection(): Collection
    {
        return $this->logins;
    }

    public function headings(): array
    {
        return ['Número USP', 'Nome', 'Data', 'Hora', 'Computador', 'Patrimônio', 'Tipo'];
    }

    /** @param Login $login */
    public function map($login): array
    {
        $serial = Date::PHPToExcel($login->login_em);

        return [
            $login->codpes,
            $this->nome,
            floor($serial),
            $serial - floor($serial),
            $login->host_name,
            $login->numpat ? $login->maquina : '',
            $login->tipo_texto,
        ];
    }

    public function columnFormats(): array
    {
        return ['C' => 'dd/mm/yyyy', 'D' => 'hh:mm:ss'];
    }

    /** Texto sempre como texto: nome de máquina não vira número nem fórmula */
    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
