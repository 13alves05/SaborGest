# Requisitos oficiais dos professores — Programação Mobile (PM)

> Fonte: conteúdo da UC 18076-PM disponibilizado no Moodle e transcrito pelo aluno nesta conversa.
> Data de registo: 2026-12-03.
> Âmbito: primeira entrega do projeto Android e materiais de apoio apresentados na disciplina.
>
> **Regra de interpretação:** distinguir sempre requisitos explicitamente obrigatórios para a entrega de ferramentas, bibliotecas e exemplos que apenas aparecem nos materiais das aulas. A presença de uma tecnologia num exercício não significa, por si só, que seja obrigatória no projeto.

## 1. Primeira entrega

- **Prazo:** 10 de dezembro de 2026.
- **Peso:** 20% da avaliação final da UC.
- **Peso no projeto:** 1/3 do projeto.

### 1.1 Implementações obrigatórias

A aplicação Android deve incluir:

1. Login, manter login/sessão iniciada e logout.
2. Obtenção de JSON e apresentação dos dados através de `RecyclerView`.
3. Detalhe de um item.
4. Menu.
5. Logótipo.
6. Internacionalização (I18N).
7. Navegação sem erros.

### 1.2 Elementos a submeter

- Pasta do projeto Android comprimida em formato ZIP, sem a pasta `build`.
- Na caixa de texto da submissão:
  - um utilizador para teste e respetiva palavra-passe;
  - o endereço URL do projeto no GitHub.
- Partilhar o repositório GitHub com o utilizador `nveloso-ua`.

## 2. Ferramentas e referências indicadas

- Android Studio: https://developer.android.com/studio
- Android Asset Studio: https://romannurik.github.io/AndroidAssetStudio
- App resources overview: https://developer.android.com/guide/topics/resources/providing-resources
- Material Design 3: https://m3.material.io
- Google Fonts: https://fonts.google.com

Estas referências foram fornecidas como recursos de apoio. Não devem ser convertidas automaticamente em requisitos funcionais adicionais.

## 3. Infraestrutura e API indicadas

- Servidor de base de dados: http://mysql-sa.mgmt.ua.pt/
- Endpoint de destinos indicado no material: https://esan-tesp-ds-paw.web.ua.pt/nveloso/api/getDestinos.php

O endpoint foi apresentado no conteúdo enviado como ligação para a API de destinos. Confirmar o URL efetivo no Moodle/código se for necessário testá-lo; não assumir que o sufixo textual “Ir” faz parte do endereço.

## 4. Conteúdos e exemplos das aulas

### 4.1 Base para projetos

- `Base_Menu_Inflater`: menu inferior, três layouts e utilização de `FrameLayout`.
- `Base_Menu_Fragmentos`: menu inferior e três fragmentos simples.
- `TabLayout_Inflate`: menu inferior, dois fragmentos simples e utilização de `LayoutInflater` no `TabLayout` do segundo fragmento.

### 4.2 Exemplo Viagens

O material descreve:

- utilização de `RecyclerView`;
- classe para definir o modelo de dados;
- duas versões do adapter:
  - uma baseada em `RecyclerView.Adapter<VH>`;
  - outra baseada em `ListAdapter<T, VH>`;
- biblioteca Retrofit para acesso remoto;
- biblioteca Glide para imagens.

### 4.3 Exemplo JSON Reader

O material descreve:

- menu inferior com duas opções;
- leitura de JSON por ficheiro local colocado no diretório `raw`;
- leitura de JSON por acesso remoto;
- dois fragmentos simples, um para cada opção do menu;
- utilização de Retrofit para acesso remoto;
- quando não existe Internet, descarregar o ficheiro e guardá-lo localmente.

### 4.4 Outros exercícios disponibilizados

- Cálculo do Índice de Massa Corporal (IMC).
- App da UA (TableLayout).
- Pizzaria App.
- Car Rental.
- Galeria de imagens e transições.
- Loja com WebView.
- Browser com WebView.
- Alarmes.
- Gestão de dados com BottomNavigation e com Toolbar.
- Login — Parte 1 e Parte 2; soluções indicadas com Volley e Retrofit.
- Agenda.

## 5. Tecnologias mencionadas — classificação correta

| Tecnologia/recurso | Evidência no material | Interpretação |
|---|---|---|
| Android Studio | Ligação fornecida | Ferramenta de desenvolvimento indicada |
| Kotlin | UC de Programação Mobile e projeto Android | Linguagem usada no contexto da disciplina; confirmar no projeto |
| XML/layouts | Exemplos de layouts, TableLayout, FrameLayout e recursos Android | Conteúdo de interface abordado |
| RecyclerView | Requisito explícito da primeira entrega e exemplo Viagens | Obrigatório na primeira entrega |
| JSON | Requisito explícito da primeira entrega e exemplo JSON Reader | Obrigatório na primeira entrega |
| Retrofit | Exemplos Viagens e JSON Reader | Biblioteca ensinada/apresentada; não declarar obrigatória sem indicação explícita |
| Glide | Exemplo Viagens | Biblioteca ensinada/apresentada; não declarar obrigatória sem indicação explícita |
| Volley | Solução de um exercício de Login | Alternativa apresentada; não declarar obrigatória |
| Fragments | Exemplos de base para projetos e JSON Reader | Conteúdo de apoio |
| LayoutInflater | Exemplo TabLayout_Inflate | Conteúdo de apoio |
| TabLayout | Exemplo TabLayout_Inflate | Conteúdo de apoio |
| WebView | Exercícios Loja e Browser | Conteúdo de apoio |
| Android Resources | Ligação fornecida | Referência de apoio |
| Material Design 3 | Ligação fornecida | Referência de design |
| Google Fonts | Ligação fornecida | Recurso tipográfico |
| Android Asset Studio | Ligação fornecida | Ferramenta para recursos gráficos |

**Não inferir que todas as bibliotecas ou padrões acima são obrigatórios no SaborGest.** A obrigatoriedade deve resultar do enunciado da entrega ou de instrução explícita do docente.

## 6. Checklist de auditoria da primeira entrega

Ao rever o SaborGest, verificar cada ponto com evidência no código e, quando possível, execução real:

- [ ] Login funcional.
- [ ] Sessão/login mantido conforme esperado.
- [ ] Logout funcional.
- [ ] Pedido/obtenção de JSON funcional.
- [ ] Dados apresentados em RecyclerView.
- [ ] Ecrã de detalhe de um item.
- [ ] Menu implementado.
- [ ] Logótipo incluído.
- [ ] I18N implementada.
- [ ] Navegação testada sem erros.
- [ ] Projeto Android compila.
- [ ] ZIP preparado sem pastas `build`.
- [ ] Utilizador de teste e palavra-passe preparados para a submissão.
- [ ] URL GitHub incluído na submissão.
- [ ] Acesso do utilizador `nveloso-ua` confirmado.

## 7. Regras para futuras revisões do SaborGest

1. Usar esta documentação como referência persistente dos requisitos de PM.
2. Não acrescentar funcionalidades, bibliotecas ou arquitetura só por parecerem melhorias.
3. Separar sempre: **obrigatório pelo professor**, **conteúdo demonstrado nas aulas**, **decisão já existente no projeto** e **sugestão opcional**.
4. Não remover funcionalidades existentes sem verificar primeiro se são necessárias para outra UC ou entrega.
5. Não afirmar que um requisito está concluído sem evidência no código e/ou teste correspondente.
6. Se surgir novo material do professor que altere ou esclareça estes pontos, atualizar esta documentação preservando a origem e a distinção entre requisito e exemplo.
