<?php

namespace App\Services\Fontes;

/**
 * Uma fonte de dados extra dos computadores (samba, withsecure, copaco...).
 * Hoje as implementações leem CSVs exportados; para usar o serviço real basta
 * escrever outra implementação e trocá-la em config/dashboard.php.
 */
interface FonteComputadores
{
    /** Nome curto, usado nas mensagens do comando de sync */
    public function nome(): string;

    /** Colunas da tabela computadores que esta fonte preenche */
    public function colunas(): array;

    /**
     * Dados indexados pelo numpat: [numpat => [coluna => valor, ...]].
     * Deve lançar exceção se a fonte estiver indisponível (assim o sync mantém os dados anteriores).
     */
    public function porPatrimonio(): array;
}
