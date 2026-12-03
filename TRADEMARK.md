# Marka politikası — "Vergi Evi" adı ve logosu

Bu depodaki **kaynak kod** GNU AGPL-3.0 ile lisanslanmıştır ([LICENSE](LICENSE)). AGPL telif hakkını düzenler; **marka hakkı vermez**.
"Vergi Evi" adı, vergievi.com alan adı, "Vergi Evi" logosu ve sitenin marka görselleri (logo, simge, paylaşım görselleri)
**bu lisansın kapsamı dışındadır** ve depoya dahil edilmemiştir.

## Serbestçe yapabilecekleriniz

- Kodu AGPL-3.0 koşullarıyla kullanmak, değiştirmek, kendi sitenizde çalıştırmak ve dağıtmak.
- Projeye atıf yapmak: "Bu site, Vergi Evi açık kaynak projesine dayanır" gibi doğru ve yanıltıcı olmayan bir cümle ve depoya bağlantı.
- Değişiklik yapmadan çatallamak (fork) ve katkı amacıyla depo adını GitHub'da olduğu gibi kullanmak.

## İzin gerektirenler

- Kendi kurulumunuzu, hizmetinizi ya da ürününüzü **"Vergi Evi"** veya buna karışıklık yaratacak kadar benzer bir adla
  (ör. "VergiEvi", "Vergi Evim", "Vergi Evi Pro") adlandırmak ya da tanıtmak.
- "Vergi Evi" logosunu, simgesini veya marka görsellerini kullanmak.
- Kurulumunuzun resmî Vergi Evi sitesi olduğu ya da onunla bağlantılı, onaylı veya desteklenen bir hizmet olduğu izlenimini vermek.

## Kendi kurulumunuz için

Depodaki başlangıç verisi bilinçli olarak **yer tutucu** değerlerle gelir: site adı "Site Adı", örnek e-posta, örnek alan adı
(`alanadi.com`) ve nötr yer tutucu logo/simgeler (`assets/img/brand/`, `favicon.ico`, `assets/img/og/og-default.png`).
Yayına almadan önce:

1. **Yönetim → Site Ayarları**: site adı, kurum adı, iletişim ve KVKK veri sorumlusu bilgileri.
2. **Yönetim → Görseller**: kendi logonuz, simgeniz ve 1200×630 paylaşım görseliniz.
3. Kodda yer tutucu olarak kalan değerler: `app/core/Seo.php` (`ALTERNATE_NAMES`), `app/config/config.php` → `mail` bölümü
   (`from`, `domain`, `server_ip`).

## İletişim

Marka kullanımı izni için depoda "marka" etiketli bir konu (issue) açın; kişisel bilgi paylaşmayın.

---

Bu belge hukuki danışmanlık değildir ve lisans metnini değiştirmez; çelişki hâlinde [LICENSE](LICENSE) ve yürürlükteki mevzuat geçerlidir.
