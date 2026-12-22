/* inicia o VLibras (tradutor de Libras). Fica em arquivo proprio para a pagina
   nao precisar de script na propria pagina (CSP sem 'unsafe-inline'). */
if (window.VLibras && window.VLibras.Widget) {
  new window.VLibras.Widget('https://vlibras.gov.br/app');
}
