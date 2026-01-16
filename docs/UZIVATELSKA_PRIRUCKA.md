# EventHub - Uživatelská příručka

## 📋 O aplikaci

**EventHub** je webová aplikace pro správu a vyhledávání událostí. Umožňuje uživatelům prohlížet, vytvářet a spravovat různé typy akcí jako jsou koncerty, sportovní události, divadelní představení, výstavy a konference.

---

## 🚀 Jak začít

### 1. Přístup k aplikaci
Otevřete webový prohlížeč a přejděte na adresu aplikace.

### 2. Prohlížení událostí
- Na úvodní stránce vidíte nadcházející události
- Klikněte na **"Katalog událostí"** pro zobrazení všech akcí
- Použijte filtry pro vyhledání konkrétních událostí

---

## 👤 Uživatelské role

### Nepřihlášený uživatel
- Může prohlížet katalog událostí
- Může zobrazit detail každé události
- Může filtrovat události podle kategorie a data

### Přihlášený uživatel
- Všechny možnosti nepřihlášeného uživatele
- Může vytvářet nové události
- Může upravovat a mazat své vlastní události
- Má přístup k profilu s přehledem svých událostí

### Administrátor
- Všechny možnosti přihlášeného uživatele
- Může upravovat a mazat všechny události
- Může spravovat uživatele (blokovat, povyšovat na admina)
- Může spravovat kategorie událostí

---

## 📝 Registrace

1. Klikněte na tlačítko **"Registrace"** v pravém horním rohu
2. Vyplňte registrační formulář:
   - **Uživatelské jméno** (min. 3 znaky, pouze písmena, čísla a podtržítka)
   - **Email** (platná emailová adresa)
   - **Heslo** (min. 6 znaků)
   - **Potvrzení hesla** (musí se shodovat s heslem)
3. Klikněte na **"Zaregistrovat se"**

![Registrační formulář](images/register.png)

---

## 🔐 Přihlášení

1. Klikněte na **"Přihlásit se"**
2. Zadejte:
   - **Email**
   - **Heslo**
3. Klikněte na **"Přihlásit se"**

---

## 📅 Vytvoření události

1. Po přihlášení klikněte na **"Vytvořit událost"** v navigaci
2. Vyplňte formulář:
   - **Název události** (povinné, max. 100 znaků)
   - **Popis** (povinné, min. 10 znaků)
   - **Kategorie** (vyberte z nabídky)
   - **Datum** (povinné, nemůže být v minulosti)
   - **Čas** (povinné)
   - **Místo konání** (povinné)
   - **Adresa** (volitelné)
   - **Obrázek** (volitelné, max. 5 MB, formáty: JPG, PNG, GIF, WebP)
3. Klikněte na **"Vytvořit událost"**

### Tipy pro vytváření událostí:
- Použijte výstižný název
- V popisu uveďte důležité informace (program, cena, věkové omezení)
- Přidejte obrázek pro větší atraktivitu

---

## 🔍 Vyhledávání a filtrování

### AJAX vyhledávání
- Na úvodní stránce použijte vyhledávací pole
- Výsledky se zobrazují automaticky během psaní
- Vyhledává v názvu, popisu a místě konání

### Filtry v katalogu
1. Přejděte do **"Katalog událostí"**
2. Použijte dostupné filtry:
   - **Kategorie** - vyberte typ události
   - **Datum od** - zobrazí události od zvoleného data
   - **Datum do** - zobrazí události do zvoleného data
3. Klikněte na **"Filtrovat"**
4. Pro zrušení filtrů klikněte na **"Zrušit filtry"**

---

## 📖 Stránkování

Při velkém počtu událostí (více než 40) se zobrazí stránkování:
- Použijte tlačítka **«** a **»** pro přechod na první/poslední stránku
- Použijte **‹** a **›** pro předchozí/další stránku
- Klikněte na číslo stránky pro přímý přechod
- **Zadejte číslo stránky** do pole a stiskněte Enter pro rychlý přechod

---

## ✏️ Úprava události

1. Přejděte na detail své události
2. Klikněte na **"Upravit"**
3. Upravte potřebné údaje
4. Klikněte na **"Uložit změny"**

> **Poznámka:** Upravovat můžete pouze své vlastní události (administrátoři mohou upravovat všechny).

---

## 🗑️ Smazání události

1. Přejděte na detail události
2. Klikněte na **"Smazat událost"**
3. Potvrďte smazání v dialogu

> **Upozornění:** Smazání je nevratné!

---

## 👤 Profil uživatele

V profilu najdete:
- Přehled vašich vytvořených událostí
- Možnost změny hesla
- Rychlé odkazy na úpravu událostí

### Změna hesla
1. Přejděte do **"Můj profil"**
2. Vyplňte:
   - **Současné heslo**
   - **Nové heslo**
   - **Potvrzení nového hesla**
3. Klikněte na **"Změnit heslo"**

---

## 🛡️ Administrace

### Správa uživatelů (pouze admin)
- Přístup: **"Správa uživatelů"** v navigaci
- **Blokovat/Odblokovat** - zabraňuje přihlášení uživatele
- **Povýšit na admina/Odebrat admin práva** - mění roli uživatele

### Správa kategorií (pouze admin)
- Přístup: **"Správa kategorií"** v navigaci
- Přidat novou kategorii
- Upravit existující kategorie
- Smazat nepoužívané kategorie

---

## 🖨️ Tisk

Stránky jsou optimalizovány pro tisk:
- Navigace a formuláře se nezobrazují
- Obsah je přizpůsoben formátu A4
- Kontrastní barvy pro čitelnost

Pro tisk použijte **Ctrl+P** (Windows) nebo **Cmd+P** (Mac).

---

## ❓ Řešení problémů

### Nemohu se přihlásit
- Zkontrolujte, zda používáte správný email
- Zkontrolujte, zda jste správně zadali heslo (rozlišují se velká/malá písmena)
- Váš účet mohl být zablokován administrátorem

### Událost se nezobrazuje
- Událost mohla být smazána
- Zkontrolujte nastavené filtry
- Obnovte stránku (F5)

### Obrázek se nenahrál
- Zkontrolujte velikost souboru (max. 5 MB)
- Podporované formáty: JPG, PNG, GIF, WebP
- Zkuste jiný obrázek

---

## 📞 Kontakt

V případě problémů kontaktujte:
- **Email:** info@eventhub.cz

---

*EventHub © 2026 - Semestrální práce ZWA*

