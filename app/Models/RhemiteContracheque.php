<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RhemiteContracheque extends Model
{
    protected $table = 'rhemitecontracheque';
    protected $primaryKey = 'rh85_sequencial';
    public $timestamps = false; // se a tabela não tiver created_at/updated_at

    // MUITO IMPORTANTE → falar para o Laravel que a PK é auto increment
    public $incrementing = true;

    // E que o tipo é inteiro (se for bigint, troque)
    protected $keyType = 'int';

    protected $fillable = [
        'rh85_regist',
        'rh85_anousu',
        'rh85_mesusu',
        'rh85_dataemissao',
        'rh85_horaemissao',
        'rh85_sigla',
        'rh85_codautent',
        'rh85_ip',
        'rh85_externo'
    ];

    /**
     * Código aleatório de 20 caracteres, o tamanho da coluna. Começa com letra
     * para se distinguir dos códigos antigos, que só têm números.
     */
    public static function novoCodigoAutenticacao(): string
    {
        return 'p'.substr(bin2hex(random_bytes(10)), 0, 19);
    }

    /**
     * Os códigos antigos são formados por matrícula, competência e sequencial.
     */
    public function temCodigoPrevisivel(): bool
    {
        return ctype_digit(trim((string) $this->rh85_codautent));
    }
}
