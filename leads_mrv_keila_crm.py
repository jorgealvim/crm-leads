st.title('CRM Leads MRV Keila')
st.write('Visualize, filtre e gerencie seus leads.')
st.dataframe(df)

import pandas as pd
import streamlit as st

# Carregar o arquivo CSV
df = pd.read_csv('leads_mrv_keila.csv')

# Melhorar visual
st.set_page_config(page_title='CRM Leads MRV Keila', layout='wide')
st.markdown("""
<style>
.main {background-color: #f5f5f5;}
.stButton>button {background-color: #4CAF50; color: white;}
.stDataFrame {background-color: #fff;}
</style>
""", unsafe_allow_html=True)

st.title('CRM Leads MRV Keila')
st.markdown('''<span style="color:#4CAF50;font-size:20px">Visualize, filtre e gerencie seus leads com facilidade.</span>''', unsafe_allow_html=True)

# Busca avançada
busca = st.text_input('Buscar por nome, telefone ou negócio:')
if busca:
    df = df[df.apply(lambda row: busca.lower() in str(row).lower(), axis=1)]

# Filtros avançados
col1, col2, col3 = st.columns(3)
with col1:
    prioridade = st.multiselect('Prioridade', df['prioridade'].unique())
    if prioridade:
        df = df[df['prioridade'].isin(prioridade)]
with col2:
    tipo = st.multiselect('Tipo de negócio', df['tipo_negocio'].unique())
    if tipo:
        df = df[df['tipo_negocio'].isin(tipo)]
with col3:
    rating = st.multiselect('Rating', df['rating'].unique())
    if rating:
        df = df[df['rating'].isin(rating)]

# Links clicáveis
def make_clickable(val, tipo):
    if pd.isna(val) or val == '':
        return ''
    if tipo == 'website':
        return f'<a href="{val}" target="_blank">Site</a>'
    if tipo == 'google_maps_url':
        return f'<a href="{val}" target="_blank">Maps</a>'
    if tipo == 'telefone_whatsapp':
        return f'<a href="https://wa.me/{val.replace(",","").replace("+","")}" target="_blank">WhatsApp</a>'
    return val

df['website'] = df['website'].apply(lambda x: make_clickable(x, 'website'))
df['google_maps_url'] = df['google_maps_url'].apply(lambda x: make_clickable(x, 'google_maps_url'))
df['telefone_whatsapp'] = df['telefone_whatsapp'].apply(lambda x: make_clickable(x, 'telefone_whatsapp'))

# Exibir tabela com links
st.markdown('<br>', unsafe_allow_html=True)
st.write(f"<b>Total de contatos:</b> {len(df)}", unsafe_allow_html=True)
st.markdown('<br>', unsafe_allow_html=True)
st.write('Clique nos links para acessar site, mapa ou WhatsApp.')
st.write(df.to_html(escape=False, index=False), unsafe_allow_html=True)

# Exportar para Excel
st.download_button('Exportar para Excel', df.to_csv(index=False), 'leads_filtrados.csv')
