@echo off
title Sistem PLP-II - buat-pembaruan-infinityfree
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0buat-pembaruan-infinityfree.ps1"
