import sqlite3
import openpyxl
import sys
import os

print("=" * 60)
print("AsistNet - Análisis de Estructura")
print("=" * 60)

try:
    # Rutas
    excel_file = r'C:\wamp64\www\YanguasEjercicios\mockups-asist-net\database\Aprendices.xlsx'
    db_file = r'C:\wamp64\www\YanguasEjercicios\mockups-asist-net\database\Asistnet.db'
    
    # 1. Analizar Excel
    print("\n📖 ESTRUCTURA DEL EXCEL:")
    wb = openpyxl.load_workbook(excel_file, read_only=True, data_only=True)
    
    if 'aprendices' in wb.sheetnames:
        ws = wb['aprendices']
    elif 'Aprendices' in wb.sheetnames:
        ws = wb['Aprendices']
    else:
        ws = wb.active
    
    print(f"Hoja: {ws.title}")
    
    # Leer encabezados
    headers = []
    for cell in ws[1]:
        headers.append(cell.value)
    
    print("\nColumnas en Excel:")
    for i, h in enumerate(headers):
        print(f"  {i}: {h}")
    
    # Muestra de primera fila de datos
    print("\nPrimera fila de datos:")
    first_row = list(ws.iter_rows(min_row=2, max_row=2, values_only=True))[0]
    for i, val in enumerate(first_row):
        print(f"  {headers[i]}: {val}")
    
    # 2. Analizar SQLite
    print("\n" + "=" * 60)
    print("💾 ESTRUCTURA DE SQLITE:")
    conn = sqlite3.connect(db_file)
    cursor = conn.cursor()
    
    cursor.execute("PRAGMA table_info(aprendices)")
    columns = cursor.fetchall()
    
    print("\nColumnas en tabla 'aprendices':")
    for col in columns:
        pk = " (PK)" if col[5] else ""
        print(f"  {col[0]}: {col[1]} - {col[2]}{pk}")
    
    conn.close()
    wb.close()
    
    print("\n" + "=" * 60)
    print("✅ Análisis completado")
    print("Por favor revise que las columnas coincidan")
    print("=" * 60)
    
except Exception as e:
    print(f"\n❌ Error: {e}")
    import traceback
    traceback.print_exc()
