# Se carga solo desde verificar.sh con el proyecto efímero y datos de demostración.
[[ ${CLINICA_PRUEBA:-} == 1 && ${proyecto:-} == clinica-test-* && -n ${QA:-} ]] || exit 2
dbtest() {
    sqlEnsayo -BN bd_clinica "$@"
}
dbtest > "$QA/data/estructura.tsv" <<'SQL'
SELECT 'tabla',TABLE_NAME,COALESCE(ENGINE,'-'),COALESCE(TABLE_COLLATION,'-') FROM information_schema.tables WHERE table_schema=database() AND table_type='BASE TABLE' ORDER BY TABLE_NAME;
SELECT 'vista',TABLE_NAME FROM information_schema.views WHERE table_schema=database() ORDER BY table_name;
SELECT 'rutina',ROUTINE_NAME,ROUTINE_TYPE FROM information_schema.routines WHERE routine_schema=database();
SELECT 'trigger',TRIGGER_NAME,EVENT_MANIPULATION,EVENT_OBJECT_TABLE,ACTION_TIMING FROM information_schema.triggers WHERE trigger_schema=database() ORDER BY event_object_table;
SELECT 'restriccion',constraint_type,COUNT(*) FROM information_schema.table_constraints WHERE table_schema=database() GROUP BY constraint_type;
SELECT 'fk',table_name,constraint_name,referenced_table_name,delete_rule,update_rule FROM information_schema.referential_constraints WHERE constraint_schema=database();
SELECT 'sinPK',table_name FROM information_schema.tables t WHERE table_schema=database() AND table_type='BASE TABLE' AND NOT EXISTS (SELECT 1 FROM information_schema.table_constraints i WHERE i.table_schema=t.table_schema AND i.table_name=t.table_name AND constraint_type='PRIMARY KEY');
SELECT 'indice',table_name,index_name,GROUP_CONCAT(column_name ORDER BY seq_in_index) FROM information_schema.statistics WHERE table_schema=database() GROUP BY table_name,index_name;
SELECT 'permisos',privilege_type FROM information_schema.schema_privileges WHERE REPLACE(table_schema, CHAR(92), '')=database()
    AND GRANTEE=CONCAT(QUOTE('clinica'), '@', QUOTE('%'));
SELECT 'borrado',table_name FROM information_schema.table_privileges WHERE table_schema=database() AND GRANTEE=CONCAT(QUOTE('clinica'), '@', QUOTE('%')) AND privilege_type='DELETE';
SELECT 'version',VERSION(),@@session.time_zone,@@GLOBAL.sql_mode;
SQL
# El guion bajo del esquema puede aparecer escapado en schema_privileges.
awk -F '\t' '
    $1=="permisos" {permiso[$2]++; total++}
    $1=="sinPK" {print "Tabla sin clave primaria", $2; error=1}
    END {
        if (total!=3 || !permiso["SELECT"] || !permiso["INSERT"] || !permiso["UPDATE"]) {
            print "Permisos de esquema inesperados"; error=1
        }
        exit error
    }
' "$QA/data/estructura.tsv"
echo 'Inventario completado'
dbtest > "$QA/fk.sql" <<'SQL'
SELECT CONCAT('SELECT ''',table_name,''',''',constraint_name,''',COUNT(*) FROM `',table_name,'` hijo LEFT JOIN `',referenced_table_name,'` padre ON ',
    GROUP_CONCAT(CONCAT('hijo.`',column_name,'`=padre.`',referenced_column_name,'`') ORDER BY ordinal_position SEPARATOR ' AND '),
    ' WHERE ', GROUP_CONCAT(CONCAT('hijo.`',column_name,'` IS NOT NULL') ORDER BY ordinal_position SEPARATOR ' AND '),
    ' AND padre.`',MIN(referenced_column_name),'` IS NULL;')
FROM information_schema.key_column_usage WHERE table_schema=database() AND referenced_table_name IS NOT NULL GROUP BY table_name,constraint_name,referenced_table_name;
SQL
dbtest < "$QA/fk.sql" > "$QA/data/relaciones.tsv"
dbtest > "$QA/contar.sql" <<'SQL'
SELECT CONCAT('SELECT ''',table_name,''',COUNT(*) FROM `',table_name,'`; CHECKSUM TABLE `',table_name,'` EXTENDED; CHECK TABLE `',table_name,'` QUICK;')
FROM information_schema.tables WHERE table_schema=database() AND table_type='BASE TABLE' ORDER BY table_name;
SQL
dbtest < "$QA/contar.sql" > "$QA/data/antes.tsv"
echo 'Verificación de relaciones y tablas completada'
sqlEnsayo -e "CREATE DATABASE qa_restaurada CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
componer exec -T db sh -ec 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb-dump --single-transaction --routines --triggers --events --hex-blob -uroot bd_clinica' | sed 's/`bd_clinica`\./`qa_restaurada`./g' | sqlEnsayo qa_restaurada
sqlEnsayo -BN qa_restaurada < "$QA/contar.sql" | sed 's/^qa_restaurada\./bd_clinica./' > "$QA/data/despues.tsv"
diff -u "$QA/data/antes.tsv" "$QA/data/despues.tsv" > "$QA/data/diferencias.txt" || { echo 'Hay diferencias al restaurar' >&2; exit 1; }
sqlEnsayo -BN qa_restaurada < "$QA/fk.sql" > "$QA/data/relaciones-restaurada.tsv"
sqlEnsayo -BN qa_restaurada > "$QA/data/restauracion.tsv" <<'SQL'
SELECT 'vistas',COUNT(*) FROM information_schema.views WHERE table_schema=database();
SELECT 'disparadores',COUNT(*) FROM information_schema.triggers WHERE trigger_schema=database();
SELECT 'rutinas',COUNT(*) FROM information_schema.routines WHERE routine_schema=database();
SELECT 'fk',COUNT(*) FROM information_schema.referential_constraints WHERE constraint_schema=database();
SELECT 'referencias_externas',COUNT(*) FROM information_schema.views WHERE table_schema=database() AND view_definition LIKE '%bd_clinica%';
SQL
# Las sumas nulas y los chequeos fallidos invalidan la comparación.
awk -F '\t' '
    NR%3==2 && $2 !~ /^[0-9]+$/ {exit 1}
    NR%3==0 && ($3!="status" || $4!="OK") {exit 1}
    END {if (!NR || NR%3) exit 1}
' "$QA/data/antes.tsv"
for archivo in relaciones relaciones-restaurada; do
    awk -F '\t' '
        NR==FNR {if ($1=="fk") claves++; next}
        NF!=3 || $3!="0" {exit 1}
        END {if (!claves || FNR!=claves) exit 1}
    ' "$QA/data/estructura.tsv" "$QA/data/$archivo.tsv"
done
awk -F '\t' '
   NR==FNR {n[$1]++;next}
   $1=="vistas" && $2!=n["vista"] {exit 1}
   $1=="disparadores" && $2!=n["trigger"] {exit 1}
   $1=="rutinas" && $2!=n["rutina"] {exit 1}
   $1=="fk" && $2!=n["fk"] {exit 1}
   $1=="referencias_externas" && $2!=0 {exit 1}
   END {if (FNR!=5) exit 1}
' "$QA/data/estructura.tsv" "$QA/data/restauracion.tsv"
echo 'Restauración completada'
