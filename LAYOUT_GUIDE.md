# Guia de Estilo e Layout - redecard4omie

Este guia define os padrões visuais e de interface para a aplicação, garantindo consistência e modernidade em futuras implementações.

## 1. Estrutura de Cores (Variáveis CSS)

A aplicação utiliza variáveis CSS para suportar temas Claro e Escuro. Sempre utilize estas variáveis em vez de cores fixas.

| Variável | Descrição |
| :--- | :--- |
| `--primary-color` | Cor principal (Laranja Omie: #ec7000) |
| `--secondary-color` | Cor secundária (Cinza Escuro: #282828) |
| `--bg-body` | Cor de fundo da página |
| `--bg-card` | Cor de fundo dos containers/cards |
| `--text-main` | Cor principal do texto |
| `--border-color` | Cor padrão para bordas e divisores |

## 2. Componentes de UI

### Cards e Seções
Utilize a classe `.card-custom` para envolver seções de conteúdo. Para títulos de seção, use `.section-title`.

```html
<div class="card-custom">
    <div class="section-title">
        <img src="..." alt="icon">
        TÍTULO DA SEÇÃO
    </div>
    <!-- Conteúdo -->
</div>
```

### Tabelas
As tabelas devem ser envolvidas por `.table-responsive-custom` para garantir bordas arredondadas e responsividade.

*   **Classe:** `.table-custom`
*   **Cabeçalho:** Sempre utilize `<thead>` com fundo escuro (definido no CSS).
*   **Hover:** Efeito de destaque suave ao passar o mouse.

### Filtros
Os rótulos dos filtros devem usar a classe `.filter-label-box` para manter a consistência com o design atual.

## 3. Tema Claro/Escuro (Dark Mode)

O tema é controlado pelo atributo `data-theme` na tag `<html>`.
*   **Persistência:** O estado é salvo no `localStorage` sob a chave `theme`.
*   **Toggle:** O botão de alternância deve chamar `ThemeManager.toggle()`.

## 4. Responsividade

*   **Containers:** Utilize `.container` do Bootstrap para centralizar o conteúdo.
*   **Grids:** Use o sistema de colunas do Bootstrap (`col-md-*`, `col-sm-*`).
*   **Tabelas:** O wrapper `.table-responsive-custom` permite scroll horizontal em dispositivos móveis sem quebrar o layout da página.

## 5. JavaScript e AJAX

*   **Feedback:** Sempre utilize o `#loader` (fadeIn/fadeOut) durante requisições assíncronas.
*   **Mensagens:** Utilize a função `mostrarMensagem(tipo, texto)` para alertas flutuantes.
*   **Debounce:** Para campos de busca (como NSU), utilize um pequeno delay (500ms) para evitar múltiplas requisições ao banco.

---
*Este guia deve ser seguido para todas as novas telas e funcionalidades do sistema.*
