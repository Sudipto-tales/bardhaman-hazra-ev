<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Resources\Pages\EditRecord;

/** No delete action: deactivate instead (keeps tracking history). */
class EditEmployee extends EditRecord
{
    protected static string $resource = EmployeeResource::class;
}
