import sqlite3
import openpyxl
import sys
import os

print("=" * 70)
print("AsistNet - Importación FINAL de Aprendices (Manejo de Duplicados)")
print("=" * 70)

try:
    excel_file = r'C:\wamp64\www\YanguasEjercicios\mockups-asist-net\database\Aprendices.xlsx'
    db_file = r'C:\wamp64\www\YanguasEjercicios\mockups-asist-net\database\Asistnet.db'
    
    conn = sqlite3.connect(db_file)
    cursor = conn.cursor()
    
    # Limpiar tabla
    print("\n📊 Limpiando tabla aprendices...")
    cursor.execute("DELETE FROM aprendices")
    conn.commit()
    
    # Cargar Excel
    print(f"\n📖 Cargando archivo Excel...")
    wb = openpyxl.load_workbook(excel_file, read_only=True, data_only=True)
    ws = wb['aprendices'] if 'aprendices' in wb.sheetnames else (wb['Aprendices'] if 'Aprendices' in wb.sheetnames else wb.active)
    
    # Leer encabezados
    headers_row = next(ws.iter_rows(min_row=1, max_row=1, values_only=True))
    headers = [str(h).strip().lower() if h else f"col_{i}" for i, h in enumerate(headers_row)]
    
    # Mapeo automático
    column_map = {}
    for i, h in enumerate(headers):
        h_clean = h.lower().strip()
        if 'documento' in h_clean and 'tipo' not in h_clean:
            column_map['documento'] = i
        elif 'tipo' in h_clean:
            column_map['tipo_identificacion'] = i
        elif 'nombre' in h_clean and 'apellido' not in h_clean:
            column_map['nombre'] = i
        elif 'apellido' in h_clean:
            column_map['apellido'] = i
        elif 'correo' in h_clean or 'email' in h_clean:
            column_map['correo'] = i
        elif 'celular' in h_clean or 'telefono' in h_clean:
            column_map['celular'] = i
        elif 'ficha' in h_clean:
            column_map['numero_ficha'] = i
        elif 'estado' in h_clean:
            column_map['estado'] = i
    
    print(f"\n   Mapeo: {column_map}")
    
    # Usar INSERT OR REPLACE para manejar duplicados
    sql = """INSERT OR REPLACE INTO aprendices (
        documento, tipo_identificacion, nombre, apellido, 
        correo, celular, numero_ficha, estado
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"""
    
    print(f"\n⚙️ Importando con manejo de duplicados...")
    imported = 0
    duplicates = 0
    
    rows = list(ws.iter_rows(min_row=2, values_only=True))
    total_rows = len(rows)
    print(f"   Total de filas: {total_rows}")
    
    seen_docs = set()
    
    for row_num, row in enumerate(rows, start=2):
        try:
            def get_val(key, default=''):
                idx = column_map.get(key)
                if idx is not None and idx < len(row) and row[idx] is not None:
                    val = str(row[idx]).strip()
                    return val if val and val != 'None' else default
                return default
            
            documento = get_val('documento', f'SIN_DOC_{row_num}')
            
            # Detectar duplicados
            if documento in seen_docs:
                documento = f"{documento}_DUP{row_num}"
                duplicates += 1
            seen_docs.add(documento)
            
            tipo_id = get_val('tipo_identificacion', 'CC')
            nombre = get_val('nombre', '')
            apellido = get_val('apellido', '')
            correo = get_val('correo', '')
            celular = get_val('celular', '')
            ficha = get_val('numero_ficha', '')
            estado = get_val('estado', 'activo')
            
            cursor.execute(sql, (documento, tipo_id, nombre, apellido, correo, celular, ficha, estado))
            imported += 1
            
            if imported % 1000 == 0:
                print(f"   Procesados: {imported}/{total_rows}...")
                conn.commit()
                
        except Exception as e:
            print(f"   ⚠️ Error fila {row_num}: {e}")
    
    conn.commit()
    
    cursor.execute("SELECT COUNT(*) FROM aprendices")
    total = cursor.fetchone()[0]
    
    print("\n" + "=" * 70)
    print("✅ IMPORTACIÓN COMPLETADA")
    print("=" * 70)
    print(f"📊 Filas en Excel: {total_rows}")
    print(f"📊 Registros importados: {imported}")
    print(f"💾 Total en BD: {total}")
    print(f"🔄 Duplicados manejados: {duplicates}")
    
    if total == total_rows:
        print(f"\n✅ PERFECTO: Todos los {total} registros importados")
    else:
        print(f"\n⚠️ Diferencia: {abs(total - total_rows)} registros")
    
    print("=" * 70)
    
    conn.close()
    wb.close()
    
except Exception as e:
    print(f"\n❌ Error: {e}")
    import traceback
    traceback.print_exc()
