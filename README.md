<img src="logo.png" alt="" width="96" align="right">

# Training Hub

Plugin que cria no GLPI uma central de treinamentos para a equipe: passo a passo, vídeos, manuais e arquivos para download em um só lugar.

*English: a training hub inside GLPI, with step-by-step articles, videos, manuals and downloads organised by category. The interface is in Brazilian Portuguese.*

## O que faz

- **Menu próprio:** adiciona **Treinamento** ao menu lateral.
- **Catálogo:** cartões por categoria, com busca por nome, resumo e conteúdo.
- **Editor:** texto formatado, escrito no próprio GLPI.
- **Arquivos:** vídeo toca na página, HTML aparece embutido, imagem vira galeria e o resto fica para download.
- **Rascunhos:** só quem edita vê o que não foi publicado.
- **Permissões por perfil:** leitura e edição separadas.

## Requisitos

| Item | Versão |
|---|---|
| GLPI | 12.0 (em uso no 12.0.3). O plugin aceita o 11, mas não foi testado nele |
| PHP | 8.2 ou superior |

## Instalação

```bash
cd /var/www/glpi/plugins
tar xzf /caminho/traininghub-1.1.0.tar.gz
chown -R www-data:www-data traininghub
cd /var/www/glpi
sudo -u www-data php bin/console plugin:install --username=glpi traininghub
sudo -u www-data php bin/console plugin:activate traininghub
sudo -u www-data php bin/console cache:clear
```

A pasta precisa se chamar `traininghub`. Na primeira instalação, o plugin cria um treinamento de exemplo.

## Uso

1. Abra **Treinamento > Gerenciar treinamentos > Novo treinamento**.
2. Preencha nome, categoria, resumo e passo a passo, e salve.
3. Anexe os arquivos e salve de novo.
4. Marque **Publicado para a equipe**.

### Permissões

Na instalação, todos os perfis da interface padrão recebem leitura, e os que administram a configuração recebem também edição. Para mudar, use a aba **Treinamento** em **Administração > Perfis**.

### Tipos de arquivo aceitos

MP4, WebM, PDF, HTML, PNG, JPG, GIF, WebP, ZIP, 7z, MSI, EXE, BAT, CMD, PS1, REG, TXT, MD, CSV, DOCX, XLSX e PPTX.

O tamanho máximo segue `upload_max_filesize` e `post_max_size` do PHP. A tela de edição mostra o limite do servidor.

## Segurança

- Os arquivos ficam em `files/_plugins/traininghub`, com nome aleatório, e só saem depois da checagem de permissão.
- Páginas HTML abrem isoladas (sandbox), sem acesso à sessão do GLPI.
- O plugin aceita instaladores e scripts. Dê o direito de edição só a pessoas de confiança.

## Migração do plugin antigo

Só para quem usava o **Treinamento** (`rzktreinamento`). Faça backup do banco e siga esta ordem:

1. Desative o antigo: `sudo -u www-data php bin/console plugin:deactivate rzktreinamento`.
2. Instale e ative o `traininghub`. Os treinamentos, arquivos e permissões são copiados. O plugin antigo não é alterado.
3. Confira tudo e só então desinstale o antigo.

## Desinstalação

**Atenção:** desinstalar apaga todos os treinamentos e arquivos enviados. Faça backup do banco e da pasta `files/_plugins/traininghub` antes. Para só ocultar o menu, desative o plugin.

## Licença e autor

Distribuído sob a **GPLv3 ou posterior** (veja [LICENSE](LICENSE)). Autor: **Diego Barros**.
