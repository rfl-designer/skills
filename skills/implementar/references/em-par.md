# Implementar em par

O agente principal escreve o teste e a produção de uma Fatia por vez. Um subagente Revisor, novo e sem o histórico do chat, confere os pontos de decisão. Não delegue a implementação: isso elimina os pontos de revisão.

## Pontos de revisão
Há 2 pontos por Fatia:

1. **RED:** antes da produção. Um teste errado conduz a Fatia inteira para o lugar errado.
2. **Fatia pronta:** depois do refactor e do ciclo rápido de `verification`.

Acrescente um ponto intermediário só quando uma etapa fixa uma decisão difícil de desfazer, como um schema, um contrato externo ou uma regra de autorização. Uma instrução do usuário sobre o ritmo prevalece, como "revise cada componente".

## Processo
1. **Plano:** Escreva o comportamento esperado, a Costura ou a Fronteira que o teste exercita e a ordem dos componentes que mudam. Siga os mecanismos do projeto: não crie migration, handler ou camada por rotina.
2. **RED:** Escreva e execute o teste. Uma falha de ambiente, banco ou configuração não comprova o RED. Se o teste passa, investigue a cobertura antes de implementar. Escreva a explicação do ponto e envie-a ao Revisor.
3. **Produção:** Implemente os componentes na ordem do plano. O teste pode continuar vermelho enquanto faltam componentes: confira que a causa é a prevista. Não esconda a falta com stub de sucesso ou retorno artificial. Um comportamento novo tem o próprio RED.
4. **Fechamento:** Confirme o GREEN, refatore, rode o ciclo rápido e envie o diff acumulado ao Revisor. Depois, siga a seção 5 do SKILL.md: integração, portão completo depois da última Fatia e `/revisar`.

Em cada ponto, escreva uma explicação curta em português: o que o teste ou o código faz, por que esta solução, o comando com o resultado e o que ainda falta. O usuário acompanha o raciocínio por ela.

## O Revisor
- **Material:** o plano, a Spec, o ticket, a configuração, os caminhos das 4 disciplinas, o diff e a explicação do ponto. Passe ponteiros, não o histórico. Use um Revisor novo em cada ponto: `fork` e retomada herdam os pontos cegos do autor.
- **Conferência:** o critério que o teste prova, o motivo da falha RED, a aderência à Spec, e a validação e a autorização preservadas. Ele não edita arquivos.
- **Retorno:** `Veredito: aprovado` ou `Veredito: achados`. Cada achado tem `arquivo:linha`, o problema, a evidência e a correção proposta.
- **Achados:** Corrija, repita o teste focado e siga; não há segunda revisão do mesmo ponto. Descarte um achado só com a execução que o refuta, gravada como `Decisão autônoma`. Um achado que exige mudar a Spec ou um contrato externo encerra a Fatia com `Bloqueio:`.
- **Falha:** Dispare um Revisor novo uma vez. Na segunda falha, ou sem subagentes, revise você mesmo com a mesma lista e registre `Independência: mesmo contexto`.
