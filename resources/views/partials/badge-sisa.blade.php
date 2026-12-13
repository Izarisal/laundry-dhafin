{{-- Waktu masuk, estimasi selesai & sisa waktu (admin). Input: $p (Pelanggan), $level (Pelanggan::levelUrgensi()) --}}
<span class="dl-sla dl-sla--{{ $level }}">{{ $p->labelSisa() }}</span>
<div class="small text-muted mt-1">Masuk {{ ($p->created_at ?? now())->format('d/m/Y H:i') }}</div>
<div class="small text-muted">Target {{ $p->batasWaktu()->format('d/m/Y H:i') }}</div>
