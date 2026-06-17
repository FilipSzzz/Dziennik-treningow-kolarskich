# VeloLog - Dziennik Treningów Kolarskich

## Opis tematu
Projekt to kompleksowa, w pełni zaimplementowana w architekturze MVC aplikacja webowa do monitorowania, analizy i logowania treningów kolarskich. Aplikacja pozwala użytkownikom na prowadzenie własnego dziennika aktywności. Posiada obsługę autoryzacji, możliwość wgrywania plików graficznych (np. zrzutów z aplikacji fitness), przypisywania rodzaju rowerów i własnych tagów. Projekt jest wyposażony w kalendarz oraz moduł administracyjny.

Główne funkcjonalności:
- Rejestracja i logowanie (haszowanie haseł) oraz poziomy dostępu (User, Admin).
- Pełny CRUD dla treningów oraz tagów.
- Relacyjna baza danych z 5 tabelami w tym relacją Wiele-do-Wielu (Treningi <-> Tagi).
- Router w architekturze Front Controller (MVC).
- Zabezpieczenie danych.
- Paginacja, sortowanie wyników oraz zaawansowane filtrowanie rekordów.
- Motyw jasny i ciemny aplikacji, zapisywany w ciasteczkach.

## Informacja o docelowej ocenie
**Docelowa ocena: 4.5**

## Instrukcja uruchomienia (Docker)

Aby uruchomić aplikację w pełni lokalnie bez konieczności konfigurowania środowiska na komputerze hosta, należy wykorzystać program Docker.

1. Upewnij się, że masz zainstalowany program [Docker Desktop](https://www.docker.com/products/docker-desktop/).
2. Sklonuj to repozytorium do wybranego folderu.
3. W terminalu, będąc w głównym katalogu projektu, uruchom komendę:
   ```bash
   docker-compose up --build
   ```
4. Kontenery zbudują się i uruchomią. Od tego momentu aplikacja jest dostępna w przeglądarce pod adresem:
   **http://localhost:8000**

5. Zainicjuj bazę danych (utworzenie tabel oraz domyślnego konta admina). W tym celu, w nowym oknie terminala (gdy kontenery już działają), uruchom komendę:
   ```bash
   docker-compose exec web php db/setup.php
   ```
**Domyślne konto administratora:**
- **Login:** admin
- **Hasło:** password123

W celu wyłączenia aplikacji, użyj komendy w terminalu:
```bash
docker-compose down
```
