import time
import sqlite3
import subprocess
import os
from datetime import datetime

# Caminhos baseados na raiz do projeto (c:\xampp\htdocs\dev\bate-ponto)
DB_PATH = os.path.join(os.path.dirname(__file__), "database", "ponto.db")
BOT_PATH = os.path.join(os.path.dirname(__file__), "automacao", "bot.py")

def get_agendamentos():
    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()

        # Mapeamento do dia da semana do Python (0=Segunda, 6=Domingo) para colunas do Banco
        dias_map = {
            0: 'segunda',
            1: 'terca',
            2: 'quarta',
            3: 'quinta',
            4: 'sexta',
            5: 'sabado',
            6: 'domingo'
        }
        dia_hoje = datetime.now().weekday()
        coluna_dia = dias_map[dia_hoje]

        # Busca apenas horários ativos para o dia de hoje
        cursor.execute(f"SELECT horario FROM agendamentos WHERE ativo = 1 AND {coluna_dia} = 1")
        horarios = [row[0] for row in cursor.fetchall()]

        conn.close()
        return horarios
    except Exception as e:
        print(f"Erro ao ler banco: {e}")
        return []

def executar_bot():
    print(f"[{datetime.now().strftime('%H:%M:%S')}] Iniciando bot de ponto...")
    try:
        # Popen permite rodar em background sem travar o scheduler
        subprocess.Popen(["python", BOT_PATH], shell=True)
    except Exception as e:
        print(f"Erro ao disparar bot: {e}")

def loop():
    print("-" * 30)
    print("ADP SCHEDULER ATIVO")
    print(f"Monitorando: {DB_PATH}")
    print("Mantenha esta janela aberta para automação.")
    print("-" * 30)

    executados = set()
    last_minute = -1

    while True:
        now = datetime.now()
        agora_hm = now.strftime("%H:%M")
        
        # Limpa o cache de executados quando muda o minuto (ou a cada ciclo de limpeza)
        if now.minute != last_minute:
            executados.clear()
            last_minute = now.minute

        horarios = get_agendamentos()

        for horario in horarios:
            if horario == agora_hm and horario not in executados:
                executar_bot()
                executados.add(horario)

        time.sleep(15) # verifica a cada 15 segundos

if __name__ == "__main__":
    loop()
