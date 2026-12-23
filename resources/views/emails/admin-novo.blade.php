<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#F3EBDD;font-family:Arial,Helvetica,sans-serif;color:#17233D">
  <div style="max-width:560px;margin:0 auto;padding:24px 16px">
    <p style="margin:0 0 12px;padding:8px 14px;background:#101829;color:#F1E9DA;font-size:14px;text-align:center"><b>Projeto de portfólio.</b> Não é o site oficial da clínica. Não envie dados reais.</p>
    <div style="background:#27508F;color:#FBF7EF;padding:20px 22px;border-radius:12px 12px 0 0">
      <strong style="font-size:20px;font-family:Georgia,'Times New Roman',serif;font-weight:normal">Clínica Escola ULBRA</strong><br>
      <span style="font-size:14px;color:#D5E0F4">Novo paciente cadastrado</span>
    </div>
    <div style="background:#FBF7EF;padding:22px;border:1px solid #D9CCB5;border-top:none;border-radius:0 0 12px 12px;line-height:1.55">
      <p>Um novo paciente realizou o cadastro no sistema:</p>
      <table style="width:100%;border-collapse:collapse;font-size:15px">
        <tr><td style="padding:6px 0;color:#4A5570;width:110px;vertical-align:top">Nome</td><td style="padding:6px 0"><strong>{{ $p->name }}</strong></td></tr>
        <tr><td style="padding:6px 0;color:#4A5570;width:110px;vertical-align:top">E-mail</td><td style="padding:6px 0">{{ $p->email }}</td></tr>
        <tr><td style="padding:6px 0;color:#4A5570;width:110px;vertical-align:top">Telefone</td><td style="padding:6px 0">{{ $p->telephone }}</td></tr>
        <tr><td style="padding:6px 0;color:#4A5570;width:110px;vertical-align:top">Cidade</td><td style="padding:6px 0">{{ $p->city }}</td></tr>
        <tr><td style="padding:6px 0;color:#4A5570;width:110px;vertical-align:top">Horário</td><td style="padding:6px 0">{{ $p->time_service }}</td></tr>
        <tr><td style="padding:6px 0;color:#4A5570;width:110px;vertical-align:top">Motivo</td><td style="padding:6px 0">{{ $p->consultation }}</td></tr>
      </table>
      <p style="color:#4A5570;font-size:13px;margin-top:18px">Acesse o painel administrativo para ver os detalhes completos.</p>
    </div>
  </div>
</body>
</html>
