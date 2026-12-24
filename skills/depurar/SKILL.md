---
name: depurar
description: Diagnostica e corrige bugs por método científico, em qualquer linguagem ou framework (reproduzir num teste, localizar por busca binária, corrigir na causa raiz e validar). Use quando um bug, erro, teste com falha ou regressão precisar de diagnóstico e correção, ou quando o usuário digitar /depurar.
---

# Diagnóstico Científico e Correção de Bugs (`/depurar`)

## Configuração e autonomia
Leia a configuração do projeto pelo ponteiro das instruções locais ou em `docs/agents/projeto.md`. Sem ela, use os defaults desta skill e cite `/setup` uma vez no resumo final. Uma instrução da sessão prevalece.

Decida sem perguntar, pela opção que o repositório sustenta. Grave cada escolha relevante no artefato da etapa como `Decisão autônoma: <escolha> — <motivo>`. Quando só o usuário conhece o fato, aplique a opção mais conservadora e reversível, grave `Suposição: <fato assumido> — <efeito se estiver errado>` e continue o fluxo. Se nenhuma opção é segura, não execute a ação: encerre com `Bloqueio: <causa> — <o que destrava>`.

## 1. Objetivo
Localizar a causa raiz de um defeito através de hipóteses verificáveis e provar a correção com um teste de regressão que falha antes do fix e passa depois.

## 2. Regras Inegociáveis
- **Pare a linha (Regra Stop-the-Line):** Nunca aplique um "chute" ou correção cosmética sem antes reproduzir o defeito de forma confiável.
- **Reproduza antes de corrigir:** Escreva um teste, na Costura ou na Fronteira, que reproduza exatamente o bug e falhe (`RED`).
- **Corrija a causa raiz, não o sintoma:** Se um dado inválido chegou à Costura, corrija a validação na Fronteira e a tipagem no contrato de dados, em vez de espalhar checagens defensivas de nulo pelo código. Não silencie a exceção: isso esconde o estado corrompido.
- **Separe a reprodução da correção:** Verifique que o teste de regressão falha sem a correção e passa com ela.
- **Ataque a premissa:** Depois de 2 correções com a mesma premissa sem GREEN, aplique a regra "Ataque a premissa" de `tdd-seams`. Sem essa skill, pare, reverta as duas correções, escreva a premissa numa frase e prove-a por execução antes da 3ª correção.

## 3. Processo (Loop de 5 Etapas)
1. **Reproduzir (Loop Vermelho):**
   - Use os comandos e o diretório de execução configurados; os comandos abaixo são exemplos de fallback.
   - Colete o stack trace, log da aplicação ou comportamento incorreto relatado.
   - Crie um teste mínimo que reproduza a falha. Execute o teste focado, com o comando da configuração, e meça a falha (`[measured]`).
2. **Localizar e Minimizar (Busca Binária):**
   - Trace o fluxo da Fronteira até a Costura, o modelo e o banco.
   - Formule de 3 a 5 hipóteses falsificáveis, ordenadas por probabilidade. Cada hipótese declara sua previsão: "Se X é a causa, mudar Y faz o bug sumir."
   - Registre a lista no relatório antes de testar a primeira hipótese.
   - Elimine hipóteses com logs temporários, despejo de valores num teste ou o log de consultas da stack até confirmar a linha exata que corrompe o estado.
   - Quando a evidência refuta uma hipótese, reverta toda alteração que ela motivou.
3. **Corrigir na Causa Raiz:**
   - Aplique a menor alteração estrutural que elimina a causa raiz respeitando `deep-modules`.
   - Remova qualquer instrumentação temporária: logs temporários e despejos de valores.
4. **Proteger (Guard & Verification):**
   - Durante o diagnóstico, execute o teste de regressão focado; use probes se disponíveis. Antes de entregar, aplique uma vez o portão completo de `verification`.
   - Quando a sessão autoriza commits, grave o teste de regressão em um commit antes do commit da correção. O histórico mostra o vermelho e depois o verde.
5. **Relatório Curto de Causa Raiz:**
   - Explique em 3 bullets: (1) Qual era a causa raiz, (2) Qual teste agora impede a regressão, (3) Qual foi o resultado medido da verificação.

## 4. Critério de saída
O teste de regressão falhou antes da correção e passou depois, com comando e saída citados. O portão completo de `verification` passou uma vez no estado corrigido.
