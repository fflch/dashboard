#!/bin/bash

OUTPUT_CSV="samba.csv"

# Cabeçalho do arquivo CSV
echo "Hostname,DataCriacao,UltimoLogin,SistemaOperacional" > "$OUTPUT_CSV"

for host in $(samba-tool computer list); do
    # Consulta os detalhes da máquina uma única vez para otimizar o tempo
    details=$(samba-tool computer show "$host")

    # 1. Extrai e converte o whenCreated (Ex: 20211004130246.0Z -> 2021-10-04 13:02:46)
    raw_created=$(echo "$details" | grep -i "^whenCreated:" | cut -d':' -f2- | xargs)
    if [ -n "$raw_created" ] && [ "${#raw_created}" -ge 14 ]; then
        data_criacao="${raw_created:0:4}-${raw_created:4:2}-${raw_created:6:2} ${raw_created:8:2}:${raw_created:10:2}:${raw_created:12:2}"
    else
        data_criacao="Desconhecida"
    fi

    # 2. Extrai e converte o lastLogonTimestamp
    raw_ts=$(echo "$details" | grep -i "^lastLogonTimestamp:" | awk '{print $2}')
    if [ -n "$raw_ts" ] && [ "$raw_ts" -gt 0 ] 2>/dev/null; then
        unix_ts=$(( (raw_ts / 10000000) - 11644473600 ))
        data_login=$(date -d @"$unix_ts" "+%Y-%m-%d %H:%M:%S" 2>/dev/null || echo "Data Invalida")
    else
        data_login="Nunca"
    fi

    # 3. Extrai o operatingSystem
    os=$(echo "$details" | grep -i "^operatingSystem:" | cut -d':' -f2- | xargs)
    [ -z "$os" ] && os="Nao informado"

    # Escreve a linha no CSV
    echo "\"$host\",\"$data_criacao\",\"$data_login\",\"$os\"" >> "$OUTPUT_CSV"
done