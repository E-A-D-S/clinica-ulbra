<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#F3EBDD;font-family:Arial,Helvetica,sans-serif;color:#17233D">
  <div style="max-width:560px;margin:0 auto;padding:24px 16px">
    <p style="margin:0 0 12px;padding:8px 14px;background:#101829;color:#F1E9DA;font-size:14px;text-align:center"><b>Projeto de portfólio.</b> Não é o site oficial da clínica. Não envie dados reais.</p>
    <div style="background:#27508F;color:#FBF7EF;padding:20px 22px;border-radius:12px 12px 0 0">
      <strong style="font-size:20px;font-family:Georgia,'Times New Roman',serif;font-weight:normal">Clínica Escola ULBRA</strong><br>
      <span style="font-size:14px;color:#D5E0F4">Cadastro recebido</span>
    </div>
    <div style="background:#FBF7EF;padding:22px;border:1px solid #D9CCB5;border-top:none;border-radius:0 0 12px 12px;line-height:1.55">
      <p>Olá, <strong>{{ $p->name }}</strong>!</p>
      <p>Recebemos o seu cadastro na <strong>Clínica Escola de Psicologia da ULBRA</strong>. Em breve entraremos em contato.</p>
      <p style="font-size:15px;background:#EFE4D0;padding:12px 14px;border-radius:10px">
        <strong>Horário de preferência informado:</strong> {{ $p->time_service }}
      </p>
      <p style="color:#4A5570;font-size:13px;margin-top:18px">Se você não realizou este cadastro, por favor ignore este e-mail. Seus dados são tratados com sigilo profissional, conforme a LGPD.</p>
    </div>
  </div>
</body>
</html>
