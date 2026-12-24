<?php

/**
 * Conteúdo inicial: um treinamento de exemplo, criado só quando a tabela está
 * vazia (primeira instalação). Nunca altera treinamentos que já existem.
 */
class PluginTraininghubSeed {

    public static function run(): void {
        global $DB;
        $T = 'PluginTraininghubTraining';
        $has = (int)$DB->request(['COUNT' => 'cpt', 'FROM' => $T::T_TRAIN])->current()['cpt'];
        if ($has > 0) {
            return;
        }
        $T::save([
            'name'      => 'Como criar um treinamento',
            'category'  => 'Primeiros passos',
            'summary'   => 'Escreva o passo a passo, anexe vídeos e arquivos e publique para a equipe.',
            'content'   => self::welcomeContent(),
            'sort'      => 10,
            'is_active' => 1,
        ]);
    }

    private static function welcomeContent(): string {
        return <<<'HTML'
<h2>Criar</h2>
<ol>
<li>Abra <b>Treinamento › Gerenciar treinamentos</b> e clique em <b>Novo treinamento</b>.</li>
<li>Preencha o nome, a categoria e o resumo. A categoria agrupa os cartões do catálogo.</li>
<li>Escreva o passo a passo no editor e salve.</li>
</ol>
<h2>Anexar arquivos</h2>
<p>Vídeos, PDFs, imagens e páginas HTML abrem na própria tela. Instaladores e documentos ficam para download.</p>
<h2>Publicar</h2>
<p>Desmarque <b>Publicado</b> para manter o treinamento como rascunho. Só quem tem direito de edição vê os rascunhos.</p>
<h2>Permissões</h2>
<p>Em <b>Administração › Perfis</b>, abra o perfil e use a aba <b>Treinamento</b> para definir quem lê e quem edita.</p>
HTML;
    }
}
