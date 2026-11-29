<?php

namespace App\Models\IngenieriaEconomica;

use Illuminate\Database\Eloquent\Model;

class PdfInformePendiente extends Model
{
    protected $table = 'ie_pdf_informes_pendientes';

    protected $primaryKey = 'informe_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['pdf_base64'];

    protected $hidden = ['pdf_base64'];
}
