# dec/13/2026 22:51:02 by RouterOS 6.45.7
# software id = 5MN8-PGBH
#
# model = RB1100x4
# serial number = 91D70A050260
/interface bridge
add name=bridge1-IP-Server
/interface ethernet
set [ find default-name=ether1 ] disabled=yes name=ether1-LA-INET speed=\
    100Mbps
set [ find default-name=ether3 ] disabled=yes name="ether3-TELKOM BACK UP"
set [ find default-name=ether4 ] auto-negotiation=no name=ether4-CLIENT
set [ find default-name=ether5 ] name=ether5-LA-IP-PUBLIC
set [ find default-name=ether6 ] name=ether6-simrs
set [ find default-name=ether7 ] name=ether7-datacenter
set [ find default-name=ether8 ] name=ether8-icbgs
set [ find default-name=ether9 ] name=ether9-SIDOKAR
set [ find default-name=ether11 ] name=ether11-Wlan
set [ find default-name=ether12 ] name=ether12-EMR-DAN-ANTROL
set [ find default-name=ether13 ] disabled=yes name=ether13-LA-2
/interface pppoe-client
add dial-on-demand=yes interface="ether3-TELKOM BACK UP" name=pppoe-Telkom \
    password=724816620 use-peer-dns=yes user=122805217883@telkom.net
/interface ethernet switch port
set 0 default-vlan-id=0
set 1 default-vlan-id=0
set 2 default-vlan-id=0
set 3 default-vlan-id=0
set 4 default-vlan-id=0
set 5 default-vlan-id=0
set 6 default-vlan-id=0
set 7 default-vlan-id=0
set 8 default-vlan-id=0
set 9 default-vlan-id=0
set 10 default-vlan-id=0
set 11 default-vlan-id=0
set 12 default-vlan-id=0
set 13 default-vlan-id=0
set 14 default-vlan-id=0
set 15 default-vlan-id=0
/interface list
add name=WAN
/interface wireless security-profiles
set [ find default=yes ] supplicant-identity=MikroTik
/ip firewall layer7-protocol
add name=ALL regexp="^.*\$"
add name=ACCEPT regexp="^.+(yahoo.co.id|yahoo.com|bpjs-kesehatan.go.id|.id|bpj\
    sketenagakerjaan.go.id|https://antrean.bpjs-kesehatan.go.id|akreditasi.kar\
    s.or.id|aspak.net|inna-ppni.or.id|fhnid.com|ristekdikti.go.id|kemdikbud.go\
    .id|pajak.go.id|mims.com|drugs.com|admedika.co.id|owlexa.com|meditap.id|po\
    m.go.id|inhealth.co.id|medscape.com|translate.google.co.id|alodokter.com|h\
    alodoc.com|hellosehat.com|doktersehat.com|dokterpost.com|pionas.pom.go.id|\
    alomedika.com|dexagroup.com|rxlist.com|medicines.org.uk|combiphar.com|pfiz\
    er.com|tabletwise.com|ncbi.nlm.nih.gov|boehringer-ingelheim.com|lkpp.go.id\
    |https://sisrute.kemkes.go.id/index.php|https://webapps.acrossasiaassist.c\
    o.id|bnidirect.bni.co.id|icd10data.com|whatsapp.com|radioonline.co.id|gmai\
    l.co.id|gmail.com|google.com|google.co.id|topdf.com|app.whatsapp.com|whats\
    app.net|plb3.menlhk.go.id|accounts.google.com|gmail|accounts.google|mail.g\
    oogle.com|ilovepdf.com|mcm.bankmandiri.co.id|bankmandiri.co.id|iziklaim.co\
    m|ebenefit.id|hospitalportal.net|docs.google.com|bit.ly/RSBHcovid19|survey\
    heart.com|plb3.menlhk.go.id|absenpwk.rsbh.co.id/login|doctopdf.com|menlhk.\
    go.id|data.covid19.go.id/user/login|data.covid19.go.id|rsbh.co.id|captcha.\
    net|accounts.google.com|developers.google.com|policies.google.com|g.co/rec\
    aptcha|admedika.co.id|sitb.id|online-pajak.com|djponline.pajak.go.id|klikp\
    ajak.id|my.klikpajak.id|indonesianrenalregistry.org|pelkesonline.inhealth.\
    co.id|simo.inhealth.co.id|miniimagesvideos.com).*\$"
add name=API regexp="^.+(api.sisrute.kemkes.go.id|kemkes.go.id).*\$"
/ip hotspot profile
add hotspot-address=10.10.10.1 login-by=mac,http-chap,http-pap,mac-cookie \
    name="HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
/ip hotspot user profile
set [ find default=yes ] keepalive-timeout=none shared-users=10 \
    status-autorefresh=6d
add idle-timeout=30m mac-cookie-timeout=0s name=OWNER open-status-page=\
    http-login rate-limit=1m/1m shared-users=10 transparent-proxy=yes
add idle-timeout=30m mac-cookie-timeout=6d name=STAFF rate-limit=1m/1m \
    shared-users=unlimited
add idle-timeout=30m mac-cookie-timeout=0s name="HP FO" rate-limit=1m/1m \
    shared-users=5
add idle-timeout=2h mac-cookie-timeout=1d name=UGD open-status-page=\
    http-login rate-limit=1m/1m shared-users=5 transparent-proxy=yes
add idle-timeout=30m mac-cookie-timeout=6d name="FARMASI KLINIS" rate-limit=\
    1m/1m
add idle-timeout=30m mac-cookie-timeout=4h name="TAMU AULA" rate-limit=5m/5m \
    shared-users=5
add idle-timeout=30m mac-cookie-timeout=1d name=PANDU rate-limit=1m/1m \
    shared-users=5
add idle-timeout=30m mac-cookie-timeout=0s name=DIREKTUR rate-limit=1m/1m \
    shared-users=3
add mac-cookie-timeout=12h name=TV_FISIO rate-limit=1m/1m shared-users=5
add idle-timeout=30m mac-cookie-timeout=0s name=DOKTER rate-limit=1m/1m \
    shared-users=30
add idle-timeout=30m mac-cookie-timeout=0s name=HP_BANGSAL rate-limit=1m/1m \
    shared-users=2
add idle-timeout=30m mac-cookie-timeout=8h name="RUANG OPERASI" \
    open-status-page=http-login rate-limit=1m/1m shared-users=25 \
    transparent-proxy=yes
add mac-cookie-timeout=0s name=PC rate-limit=1m/1m shared-users=6
add idle-timeout=30m mac-cookie-timeout=1d name=BIMUT open-status-page=\
    http-login rate-limit=1m/1m transparent-proxy=yes
add idle-timeout=30m mac-cookie-timeout=6d name=SPI rate-limit=1m/1m \
    shared-users=6
add idle-timeout=30m mac-cookie-timeout=1d name=PERINA open-status-page=\
    http-login rate-limit=1m/1m transparent-proxy=yes
add idle-timeout=30m mac-cookie-timeout=1d name=SRIKANDI open-status-page=\
    http-login rate-limit=1m/1m shared-users=3 transparent-proxy=yes
add idle-timeout=30m mac-cookie-timeout=1d name=ARJUNA open-status-page=\
    http-login rate-limit=1m/1m transparent-proxy=yes
add idle-timeout=30m mac-cookie-timeout=0s name=KASIR rate-limit=1m/1m \
    shared-users=2
add idle-timeout=2h mac-cookie-timeout=1d name=POLIKLINIK open-status-page=\
    http-login rate-limit=1m/1m shared-users=5 transparent-proxy=yes
/ip kid-control
add name=kid1
/ip pool
add name=dhcp_pool1 ranges=10.10.10.10-10.10.10.254
/ip dhcp-server
add address-pool=dhcp_pool1 disabled=no interface=ether11-Wlan lease-time=1d \
    name=dhcp2
/ip hotspot
add address-pool=dhcp_pool1 disabled=no idle-timeout=2m interface=\
    ether11-Wlan name="HOSPOT RS BHAKTI HUSADA II PURWAKARTA" profile=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
/ip hotspot user profile
add address-pool=dhcp_pool1 idle-timeout=30m keepalive-timeout=10m \
    mac-cookie-timeout=0s name="HALAYAK UMUM" rate-limit=1m/1m shared-users=5
/queue simple
add disabled=yes limit-at=1M/1M max-limit=1M/1M name=queue1 packet-marks=\
    packet-intl target=ether4-CLIENT
add disabled=yes limit-at=1M/2M max-limit=1M/2M name=queue2 packet-marks=\
    packet-iix target=ether4-CLIENT
add disabled=yes limit-at=3M/3M max-limit=100M/50M name=queue4 target=\
    ether5-LA-IP-PUBLIC
add burst-limit=5M/5M burst-threshold=1M/1M burst-time=32s/32s disabled=yes \
    limit-at=1M/1M max-limit=5M/5M name=queue3 queue=default/default target=\
    "ether3-TELKOM BACK UP"
/system logging action
add memory-lines=5000 name=simrsdns target=memory
add name=simrsdnsremote remote=10.0.2.5 target=remote
/user group
add comment="Group monitoring ACJ NEXUS" name=nexus_group policy="ssh,read,wri\
    te,test,sniff,!local,!telnet,!ftp,!reboot,!policy,!winbox,!password,!web,!\
    sensitive,!api,!romon,!dude,!tikapp"
/interface bridge port
add bridge=bridge1-IP-Server interface=ether6-simrs
add bridge=bridge1-IP-Server interface=ether7-datacenter
add bridge=bridge1-IP-Server interface=ether8-icbgs
add bridge=bridge1-IP-Server interface=ether12-EMR-DAN-ANTROL
add bridge=bridge1-IP-Server interface=ether9-SIDOKAR
/interface list member
add interface=ether5-LA-IP-PUBLIC list=WAN
add interface=ether13-LA-2 list=WAN
add interface=ether1-LA-INET list=WAN
add interface="ether3-TELKOM BACK UP" list=WAN
add interface=pppoe-Telkom list=WAN
/ip address
add address=202.152.59.242/29 disabled=yes interface=ether1-LA-INET network=\
    202.152.59.240
add address=10.11.12.1/24 interface=ether4-CLIENT network=10.11.12.0
add address=202.152.59.243/29 disabled=yes interface=ether1-LA-INET network=\
    202.152.59.240
add address=202.152.59.244 disabled=yes interface=ether1-LA-INET network=\
    202.152.59.244
add address=202.152.59.245 disabled=yes interface=ether1-LA-INET network=\
    202.152.59.245
add address=202.152.59.246 disabled=yes interface=ether1-LA-INET network=\
    202.152.59.246
add address=10.0.0.100/24 interface=bridge1-IP-Server network=10.0.0.0
add address=21.22.23.1/30 interface=ether5-LA-IP-PUBLIC network=21.22.23.0
add address=10.10.10.1/24 interface=ether11-Wlan network=10.10.10.0
add address=192.168.1.2/24 interface="ether3-TELKOM BACK UP" network=\
    192.168.1.0
add address=202.152.28.162/24 interface=ether13-LA-2 network=202.152.28.0
/ip arp
add address=10.11.12.254 comment=PENDAFTARAN_1 interface=ether4-CLIENT \
    mac-address=8C:EC:4B:46:27:7F
add address=10.11.12.253 comment=PENDAFTARAN_2 interface=ether4-CLIENT \
    mac-address=2C:4D:54:69:0B:39
add address=10.11.12.252 comment=PENDAFTARAN_3 interface=ether4-CLIENT \
    mac-address=BC:EE:7B:99:0D:EB
add address=10.11.12.251 comment=PENDAFTARAN_4 interface=ether4-CLIENT \
    mac-address=0C:9D:92:0D:8A:3C
add address=10.11.12.250 comment=PENDAFTARAN_5 interface=ether4-CLIENT \
    mac-address=8C:EC:4B:C9:02:64
add address=10.11.12.249 comment=PENDAFTARAN6_POJOK_JKN interface=\
    ether4-CLIENT mac-address=64:00:6A:17:09:CF
add address=10.11.12.248 comment=KASIR_RAJAL interface=ether4-CLIENT \
    mac-address=8C:EC:4B:41:90:DC
add address=10.11.12.247 comment=KASIR_RANAP interface=ether4-CLIENT \
    mac-address=00:0B:0E:0F:00:ED
add address=10.11.12.242 comment=POLI_MATA interface=ether4-CLIENT \
    mac-address=7C:10:C9:BE:91:FC
add address=10.11.12.237 comment=POLI_GIGI interface=ether4-CLIENT \
    mac-address=30:5A:3A:E2:65:DC
add address=10.11.12.235 comment=NURSETATION_2 interface=ether4-CLIENT \
    mac-address=7C:10:C9:BE:96:11
add address=10.11.12.232 comment=UGD interface=ether4-CLIENT mac-address=\
    8C:EC:4B:C9:03:1A
add address=10.11.12.231 comment=RADIOLOGI_DOKTER interface=ether4-CLIENT \
    mac-address=8C:EC:4B:AC:6B:3D
add address=10.11.12.229 comment=RADIOLOGI_RONTGENT interface=ether4-CLIENT \
    mac-address=28:87:BA:04:50:DE
add address=10.11.12.228 comment=LABORATORIUM interface=ether4-CLIENT \
    mac-address=8C:EC:4B:C9:02:08
add address=10.11.12.227 comment=FARMASI_RAJAL_1 interface=ether4-CLIENT \
    mac-address=8C:EC:4B:C9:01:94
add address=10.11.12.225 comment=FARMASI_RAJAL_3 interface=ether4-CLIENT \
    mac-address=8C:EC:4B:C9:02:61
add address=10.11.12.224 comment=FARMASI_RAJAL_4_APOL interface=ether4-CLIENT \
    mac-address=50:EB:F6:21:33:A8
add address=10.11.12.222 comment=FARMASI_RAJAL_6_RI interface=ether4-CLIENT \
    mac-address=8C:EC:4B:C9:02:C6
add address=10.11.12.223 comment=FARMASI_RAJAL_5_RI interface=ether4-CLIENT \
    mac-address=60:E3:27:04:A7:EB
add address=10.11.12.219 comment=MR_1_DEKAT_AC interface=ether4-CLIENT \
    mac-address=74:27:EA:0D:F2:40
add address=10.11.12.217 comment=MR_3_ATAS interface=ether4-CLIENT \
    mac-address=18:D6:C7:00:48:4B
add address=10.11.12.218 comment=MR_2_TENGAH interface=ether4-CLIENT \
    mac-address=8C:EC:4B:C9:00:DC
add address=10.11.12.213 comment=GIZI interface=ether4-CLIENT mac-address=\
    8C:EC:4B:C9:03:E0
add address=10.11.12.3 comment=KIOS-K_1 interface=ether4-CLIENT mac-address=\
    04:42:1A:26:32:4C
add address=10.11.12.5 comment=DISPLAY_ANTRIAN_FO interface=ether4-CLIENT \
    mac-address=7C:83:34:B0:D5:A2
add address=10.11.12.7 comment=DISPLAY_BED_MONEV interface=ether4-CLIENT \
    mac-address=84:39:C0:0B:1E:4B
add address=10.11.12.10 comment=DISPLAY_ANTRIAN_POLI_AREUROLOGI interface=\
    ether4-CLIENT mac-address=7C:83:34:B0:D4:AA
add address=10.11.12.12 comment=DISPLAY_ANTRIAN_FARMASI interface=\
    ether4-CLIENT mac-address=18:66:DA:2B:F5:09
add address=10.11.12.13 comment=DISPLAY_ANTRIAN_OPERASI interface=\
    ether4-CLIENT mac-address=7C:83:34:B0:CE:FF
add address=10.11.12.15 comment=MESIN_ABSEN interface=ether4-CLIENT \
    mac-address=00:17:61:12:FF:93
add address=10.11.12.21 comment=CCTV_8CH interface=ether4-CLIENT mac-address=\
    3C:1B:F8:0D:F9:87
add address=10.11.12.22 comment=CCTV_24CH interface=ether4-CLIENT \
    mac-address=68:6D:BC:D5:C0:32
add address=10.11.12.23 comment=CCTV_16CH interface=ether4-CLIENT \
    mac-address=24:32:AE:42:6D:ED
add address=10.11.12.24 comment=CCTV_32CH interface=ether4-CLIENT \
    mac-address=FC:9F:FD:2C:2E:9E
add address=10.11.12.25 comment=CCTV_16CH interface=ether4-CLIENT \
    mac-address=DC:07:F8:86:4E:23
add address=10.11.12.215 comment=CSSD interface=ether4-CLIENT mac-address=\
    00:E0:4D:6E:2A:5F
add address=10.11.12.204 comment=IT interface=ether4-CLIENT mac-address=\
    20:25:64:0D:5D:01
add address=10.11.12.212 comment=BIMA_UTARI interface=ether4-CLIENT \
    mac-address=2C:4D:54:69:0B:32
add address=10.11.12.210 comment=SRIKANDI interface=ether4-CLIENT \
    mac-address=8C:EC:4B:C9:03:3C
add address=10.11.12.209 comment=PERINA interface=ether4-CLIENT mac-address=\
    8C:EC:4B:C8:EC:88
add address=10.11.12.208 comment="RUANGAN OPERASI" interface=ether4-CLIENT \
    mac-address=8C:EC:4B:C8:FF:FD
add address=10.11.12.207 comment=ICU interface=ether4-CLIENT mac-address=\
    04:D4:C4:92:48:24
add address=10.11.12.206 comment=ARJUNA interface=ether4-CLIENT mac-address=\
    8C:EC:4B:C9:03:D8
add address=10.11.12.205 comment=PANDU interface=ether4-CLIENT mac-address=\
    30:5A:3A:52:2A:D4
add address=10.11.12.174 comment=LOGFAR1_BUFISKA interface=ether4-CLIENT \
    mac-address=94:DE:80:ED:95:6C
add address=10.11.12.9 comment=DISPLAY_ANTRIAN_POLI_AREAOBGYN interface=\
    ether4-CLIENT
/ip dhcp-server lease
add block-access=yes comment=BlokMaling mac-address=EC:B9:31:09:A8:B7
/ip dhcp-server network
add address=10.10.10.0/24 dns-server=10.10.10.1 gateway=10.10.10.1
/ip dns
set allow-remote-requests=yes servers=10.11.12.1,202.152.5.36
/ip dns static
add address=10.0.0.200 name=simrs.rsbh.hospital
/ip firewall address-list
add address=10.0.0.0/24 list=LOCAL
add address=gmail.com list=boleh_akses
add address=bpjs-kesehatan.go.id list=boleh_akses
add address=bpjs-kesehatan.go.id list=hanya_akses
add address=mail.google.com list=boleh_akses
add address=accounts.google.com list=boleh_akses
add address=gmail list=boleh_akses
add address=10.11.12.6 comment=PENYUSUP2 list=PENYUSUP
add address=10.11.12.103 comment=PENYUSUP3 list=PENYUSUP
add address=10.11.12.114 comment=PENYUSUP4 list=PENYUSUP
add address=10.11.12.115 comment=PENYUSUP5 list=PENYUSUP
add address=10.11.12.125 comment=PENYUSUP6 list=PENYUSUP
add address=10.11.12.143 comment=PENYUSUP7 list=PENYUSUP
add address=10.11.12.107 comment=PENYUSUP7 list=PENYUSUP
add address=10.11.12.113 comment=PENYUSUP7 list=PENYUSUP
add address=10.11.12.126 comment=PENYUSUP7 list=PENYUSUP
add address=10.11.12.127 comment=PENYUSUP7 list=PENYUSUP
add address=10.11.12.133 comment=PENYUSUP7 list=PENYUSUP
add address=10.11.12.134 comment=PENYUSUP7 list=PENYUSUP
add address=10.11.12.136 comment=PENYUSUP7 list=PENYUSUP
add address=10.11.12.141 comment=PENYUSUP7 list=PENYUSUP
add address=youtube.com comment="Domain Hiburan" list=BLOKIR_STREAMING
add address=www.youtube.com list=BLOKIR_STREAMING
add address=googlevideo.com list=BLOKIR_STREAMING
add address=ytimg.com list=BLOKIR_STREAMING
add address=spotify.com list=BLOKIR_STREAMING
add address=layarkaca21.com list=BLOKIR_STREAMING
add address=lk21.org.in list=BLOKIR_STREAMING
add address=10.11.12.204 comment="PC IT Admin" list=TIM_IT
add address=10.11.12.245 comment="dr Hernandi" list=TIM_IT
add address=167.172.78.76 comment="IP WEB STREAMING 1" list=BLOKIR_STREAMING
add address=154.203.167.169 comment="IP WEB STREAMING 2" list=\
    BLOKIR_STREAMING
add address=10.11.12.187 comment="PAK HERU SEMENTARA" list=TIM_IT
add address=10.11.12.254 comment=PENDAFTARAN_1 disabled=yes list=user-local
add address=10.11.12.253 comment=PENDAFTARAN_2 disabled=yes list=user-local
add address=10.11.12.252 comment=PENDAFTARAN_3 disabled=yes list=user-local
add address=10.11.12.251 comment=PENDAFTARAN_4 disabled=yes list=user-local
add address=10.11.12.250 comment=PENDAFTARAN_5 disabled=yes list=user-local
add address=10.11.12.249 comment=PENDAFTARAN6_POJOK_JKN disabled=yes list=\
    user-local
add address=10.11.12.248 comment=KASIR_RAJAL disabled=yes list=user-local
add address=10.11.12.247 comment=KASIR_RANAP disabled=yes list=user-local
add address=10.11.12.237 comment=POLI_GIGI disabled=yes list=user-local
add address=10.11.12.235 comment=NURSETATION_2 disabled=yes list=user-local
add address=10.11.12.232 comment=UGD disabled=yes list=user-local
add address=10.11.12.231 comment=RADIOLOGI_DOKTER list=user-local
add address=10.11.12.230 comment="RADIOLOGI 3 ( RONTGEN )" disabled=yes list=\
    user-local
add address=10.11.12.229 comment=RADIOLOGI_RONTGENT disabled=yes list=\
    user-local
add address=10.11.12.228 comment=LABORATORIUM disabled=yes list=user-local
add address=10.11.12.227 comment=FARMASI_RAJAL_1 disabled=yes list=user-local
add address=10.11.12.226 comment="FARKLIN 1 ( RAJAL DEKAT AC )" disabled=yes \
    list=user-local
add address=10.11.12.225 comment=FARMASI_RAJAL_3 list=user-local
add address=10.11.12.224 comment=FARMASI_RAJAL_4_APOL list=user-local
add address=10.11.12.223 comment=FARMASI_RAJAL_5_RI disabled=yes list=\
    user-local
add address=10.11.12.222 comment=FARMASI_RAJAL_6_RI list=user-local
add address=10.11.12.220 comment=HEMODIALISA disabled=yes list=user-local
add address=10.11.12.219 comment=MR_1_DEKAT_AC list=user-local
add address=10.11.12.218 comment=MR_2_TENGAH disabled=yes list=user-local
add address=10.11.12.217 comment=MR_3_ATAS disabled=yes list=user-local
add address=10.11.12.215 comment=CSSD disabled=yes list=user-local
add address=10.11.12.213 comment=GIZI list=user-local
add address=10.11.12.212 comment=BIMA_UTARI list=user-local
add address=10.11.12.210 comment=SRIKANDI disabled=yes list=user-local
add address=10.11.12.209 comment=PERINA disabled=yes list=user-local
add address=10.11.12.208 comment="RUANGAN OPERASI" disabled=yes list=\
    user-local
add address=10.11.12.207 comment=ICU disabled=yes list=user-local
add address=10.11.12.206 comment=ARJUNA disabled=yes list=user-local
add address=10.11.12.205 comment=PANDU disabled=yes list=user-local
add address=10.11.12.204 comment=IT disabled=yes list=user-local
add address=10.11.12.200 comment="CASEMIX 1 ( ASTRI )" disabled=yes list=\
    user-local
add address=10.11.12.199 comment="CASEMIX 2 ( NAFISA )" disabled=yes list=\
    user-local
add address=10.11.12.198 comment="CASEMIX 3 ( SASMI )" disabled=yes list=\
    user-local
add address=10.11.12.197 comment="CASEMIX 4 ( GENIA )" disabled=yes list=\
    user-local
add address=10.11.12.196 comment="CASEMIX 5 ( SOFYAN )" disabled=yes list=\
    user-local
add address=10.11.12.174 comment=LOGFAR1_BUFISKA disabled=yes list=user-local
add address=10.11.12.25 comment=CCTV_16CH disabled=yes list=user-local
add address=10.11.12.24 comment=CCTV_32CH disabled=yes list=user-local
add address=10.11.12.23 comment=CCTV_16CH disabled=yes list=user-local
add address=10.11.12.22 comment=CCTV_24CH disabled=yes list=user-local
add address=10.11.12.21 comment=CCTV_8CH disabled=yes list=user-local
add address=10.11.12.15 comment=MESIN_ABSEN disabled=yes list=user-local
add address=10.11.12.13 comment=DISPLAY_ANTRIAN_OPERASI disabled=yes list=\
    user-local
add address=10.11.12.12 comment=DISPLAY_ANTRIAN_FARMASI disabled=yes list=\
    user-local
add address=10.11.12.10 comment=DISPLAY_ANTRIAN_POLI_AREUROLOGI disabled=yes \
    list=user-local
add address=10.11.12.9 comment=DISPLAY_ANTRIAN_POLI_AREAOBGYN disabled=yes \
    list=user-local
add address=10.11.12.5 comment=DISPLAY_ANTRIAN_FO disabled=yes list=\
    user-local
add address=10.11.12.3 comment=KIOS-K_1 disabled=yes list=user-local
/ip firewall filter
add action=drop chain=forward comment=BlokMaling src-mac-address=\
    EC:B9:31:09:A8:B7
add action=drop chain=input comment=BlokMaling src-mac-address=\
    EC:B9:31:09:A8:B7
add action=passthrough chain=unused-hs-chain comment=\
    "place hotspot rules here" disabled=yes
add action=accept chain=forward comment="TIM IT FULL AKSES" src-address-list=\
    TIM_IT
add action=passthrough chain=unused-hs-chain comment="==================== [ B\
    ATAS SISTEM HOTSPOT BAWAAN MIKROTIK ] ====================" disabled=yes
add action=drop chain=forward comment="BLOKIR DOH GOOGLE 1" dst-address=\
    8.8.8.8 dst-port=443 in-interface=ether4-CLIENT protocol=tcp
add action=drop chain=forward comment="BLOKIR DOH GOOGLE 2" dst-address=\
    8.8.4.4 dst-port=443 in-interface=ether4-CLIENT protocol=tcp
add action=drop chain=forward comment="BLOKIR LK21 STREAMING" dst-port=443 \
    in-interface=ether4-CLIENT protocol=tcp tls-host=*lk21*
add action=drop chain=forward comment="BLOKIR LK21 STREAMING d21.team" \
    dst-port=443 in-interface=ether4-CLIENT protocol=tcp tls-host=*d21.team*
add action=drop chain=forward comment="BLOKIR LK21 STREAMING xx1.red" \
    dst-port=443 in-interface=ether4-CLIENT protocol=tcp tls-host=*xx1.red*
add action=drop chain=forward comment="BLOKIR LK21 STREAMING lk21.de" \
    dst-port=443 in-interface=ether4-CLIENT protocol=tcp tls-host=*lk21.de*
add action=drop chain=forward comment=\
    "BLOKIR LK21 STREAMING tv13.lk21official.cc" dst-port=443 in-interface=\
    ether4-CLIENT protocol=tcp tls-host=*tv13.lk21official.cc*
add action=drop chain=forward comment="BLOKIR DOH CLOUDFLARE" dst-address=\
    1.1.1.1 dst-port=443 in-interface=ether4-CLIENT protocol=tcp
add action=drop chain=forward comment="BLOKIR D21 STREAMING" dst-port=443 \
    in-interface=ether4-CLIENT protocol=tcp tls-host=*d21*
add action=drop chain=forward comment="BLOKIR QUIC YOUTUBE CHROME" dst-port=\
    443 in-interface=ether4-CLIENT protocol=udp
add action=drop chain=forward comment="BLOKIR LAYARKACA" dst-port=443 \
    in-interface=ether4-CLIENT protocol=tcp tls-host=*layarkaca*
add action=drop chain=forward comment="BLOKIR MOBILE LEGENDS" dst-port=443 \
    in-interface=ether4-CLIENT protocol=tcp tls-host=*mobilelegends*
add action=drop chain=forward comment="BLOKIR INDOXXI" dst-port=443 \
    in-interface=ether4-CLIENT protocol=tcp tls-host=*indoxxi*
add action=drop chain=forward comment="BLOKIR MOONTON" dst-port=443 \
    in-interface=ether4-CLIENT protocol=tcp tls-host=*moonton*
add action=drop chain=forward comment="DROP TARGET HIBURAN" dst-address-list=\
    BLOKIR_STREAMING in-interface=ether4-CLIENT
add action=drop chain=forward comment="BLOKIR GARENA FF" dst-port=443 \
    in-interface=ether4-CLIENT protocol=tcp tls-host=*garena*
add action=accept chain=forward comment="DROP INTERNET UN LIST NEW VERSI" \
    dst-address-list=!LOCAL layer7-protocol=ACCEPT src-address-list=\
    user-local
add action=drop chain=forward comment="BLOKIR PUBG" dst-port=443 \
    in-interface=ether4-CLIENT protocol=tcp tls-host=*pubgmobile*
add action=drop chain=forward comment="BLOKIR ROBLOX" dst-port=443 \
    in-interface=ether4-CLIENT protocol=tcp tls-host=*roblox*
add action=drop chain=forward comment="BLOKIR STEAM" dst-port=443 \
    in-interface=ether4-CLIENT protocol=tcp tls-host=*steampowered*
add action=drop chain=forward comment="BLOKIR POKI GAME" dst-port=443 \
    in-interface=ether4-CLIENT protocol=tcp tls-host=*poki*
add action=drop chain=forward comment="BLOKIR CRAZYGAMES" dst-port=443 \
    in-interface=ether4-CLIENT protocol=tcp tls-host=*crazygames*
add action=drop chain=forward dst-address-list=!LOCAL layer7-protocol=ALL \
    src-address-list=user-local
add action=drop chain=input comment="BLOKIR DNS UDP DARI WAN" dst-port=53 \
    in-interface-list=WAN protocol=udp
add action=drop chain=input comment="BLOKIR DNS TCP DARI WAN" dst-port=53 \
    in-interface-list=WAN protocol=tcp
/ip firewall mangle
add action=mark-connection chain=input comment="ISP Telkom" in-interface=\
    "ether3-TELKOM BACK UP" new-connection-mark=Telkom-Conn passthrough=no
add action=mark-routing chain=output connection-mark=Telkom-Conn \
    new-routing-mark=to_Telkom passthrough=no
add action=mark-connection chain=input comment="ISP LintasArta" in-interface=\
    ether5-LA-IP-PUBLIC new-connection-mark=LintasArta-Conn passthrough=no
add action=mark-routing chain=output connection-mark=LintasArta-Conn \
    new-routing-mark=to_LintasArta passthrough=no
/ip firewall nat
add action=passthrough chain=unused-hs-chain comment=\
    "place hotspot rules here" disabled=yes
add action=masquerade chain=srcnat comment="MASQ NET BACK UP" out-interface=\
    "ether3-TELKOM BACK UP"
add action=masquerade chain=srcnat comment="MASQ NET BACK UP" out-interface=\
    ether13-LA-2
add action=masquerade chain=srcnat comment="MASQ NETMAIN" out-interface=\
    ether5-LA-IP-PUBLIC
add action=dst-nat chain=dstnat comment="DNS Local Redirect to Telkom" \
    dst-address=10.0.0.100 dst-port=53 protocol=udp to-addresses=8.8.8.8 \
    to-ports=53
add action=dst-nat chain=dstnat dst-address=10.0.0.100 dst-port=53 protocol=\
    udp to-addresses=8.8.8.8 to-ports=53
add action=dst-nat chain=dstnat comment="DNS Local Redirect to LA" \
    dst-address=10.0.0.100 dst-port=53 protocol=udp to-addresses=202.152.5.36 \
    to-ports=53
add action=dst-nat chain=dstnat dst-address=10.0.0.100 dst-port=53 protocol=\
    udp to-addresses=202.152.0.2 to-ports=53
add action=dst-nat chain=dstnat comment="Redirect SRV SIM RS" disabled=yes \
    dst-address=202.152.59.243 dst-port=2244 protocol=tcp to-addresses=\
    10.0.0.200 to-ports=22
add action=dst-nat chain=dstnat dst-address=202.152.59.243 dst-port=80 \
    protocol=tcp to-addresses=10.0.0.200 to-ports=80
add action=dst-nat chain=dstnat disabled=yes dst-address=202.152.59.243 \
    dst-port=5342 protocol=tcp to-addresses=10.0.0.200 to-ports=5432
add action=dst-nat chain=dstnat comment="Redirect VNC User" disabled=yes \
    dst-address=202.152.59.244 dst-port=2 protocol=tcp to-addresses=10.0.0.2 \
    to-ports=5900
add action=dst-nat chain=dstnat disabled=yes dst-address=202.152.59.244 \
    dst-port=3 protocol=tcp to-addresses=10.0.0.3 to-ports=5900
add action=dst-nat chain=dstnat disabled=yes dst-address=202.152.59.244 \
    dst-port=4 protocol=tcp to-addresses=10.0.0.4 to-ports=5900
add action=dst-nat chain=dstnat comment=dvr2 disabled=yes dst-address=\
    202.152.59.242 dst-port=8012 protocol=tcp to-addresses=10.11.12.110 \
    to-ports=8012
add action=dst-nat chain=dstnat comment=API disabled=yes dst-address=\
    10.0.0.100 dst-port=8728 protocol=tcp to-addresses=202.70.136.112 \
    to-ports=53
add action=dst-nat chain=dstnat disabled=yes dst-address=10.0.0.100 dst-port=\
    8728 protocol=tcp to-addresses=8.8.8.8 to-ports=8728
add action=redirect chain=dstnat comment="SETAN MAILING WIFI 1" disabled=yes \
    dst-port=80 protocol=tcp src-address-list=PENYUSUP to-ports=8080
/ip firewall raw
add action=drop chain=prerouting comment=\
    "Blokir Total List PENYUSUP (ACJ NEXUS)" src-address-list=PENYUSUP
/ip hotspot ip-binding
add address=10.10.10.13 comment="AP UNIFI DEPAN ICU" mac-address=\
    D0:21:F9:5C:88:CD server="HOSPOT RS BHAKTI HUSADA II PURWAKARTA" \
    to-address=10.10.10.13 type=bypassed
add comment="TV Fisio" mac-address=D0:91:68:F1:79:90 server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add comment=pc_fisio mac-address=A4:FC:77:08:E1:ED server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add comment=pc_mr mac-address=F0:A7:31:AF:3D:F9 server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add comment="pc Gizi" mac-address=A4:FC:77:09:A9:C7 server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add address=10.10.10.15 comment="TP-LINK SADEWA 15" mac-address=\
    40:AE:30:54:F4:00 server="HOSPOT RS BHAKTI HUSADA II PURWAKARTA" \
    to-address=10.10.10.15 type=bypassed
/ip hotspot user
add name=IT password=twin server="HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=IIN_HUMAS password=lagisehatdanbanyakuang profile=STAFF server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=tab_poli password=rsbh12345 profile=POLIKLINIK server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=tab_srikandi password=tab_srikandi profile=SRIKANDI server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=tab_arjuna password=dinar profile=ARJUNA server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=tab_ugd password=ugd profile=UGD server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=pc_gizi password=pc_gizi profile=PC server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=pc_fisio password=pc_fisio profile=PC server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=HP_FO password=FO12345 profile="HP FO" server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=hp_kasir password=kasir profile=KASIR server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add disabled=yes name=pc_arjuna password=pc_arjuna profile=PC server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=tvfisio password=12345 profile=TV_FISIO server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=pc_mr password=syifa profile=PC server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=hp_farmasi password=hp_farmasi profile="FARMASI KLINIS" server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr hernandi" password=rsbh profile=DOKTER server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr hanna" password=rsbh profile=DOKTER server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr huda" password=rsbh profile=DOKTER server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr roni" password=rsbh profile=DOKTER server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr denisha" password="dr denisha" profile=DOKTER \
    server="HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr nurcahaya" password="dr nurcahaya" profile=\
    DOKTER server="HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add disabled=yes name=PUTRI_HRD password=PUTRI_HRD profile=STAFF server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=samsul password=rsbh profile="RUANG OPERASI" server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=hp_bangsal password=rsbh2pwk profile=HP_BANGSAL server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=andri password=rsbh profile="RUANG OPERASI" server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=roil password=rsbh profile="RUANG OPERASI" server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=andi password=rsbh profile="RUANG OPERASI" server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=misud password=rsbh profile="RUANG OPERASI" server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=reza password=rsbh profile="RUANG OPERASI" server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=siti password=rsbh profile="RUANG OPERASI" server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=yoga password=rsbh profile="RUANG OPERASI" server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=heri password=rsbh profile="RUANG OPERASI" server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=irfan password=rsbh profile="RUANG OPERASI" server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=hp_ugd password=hp_ugd profile=UGD server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=HJLINA_SPI password=rsbh profile=SPI server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr renaldi" password="dr renaldi" profile=DOKTER \
    server="HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add disabled=yes name=vip3 password=vip3 profile=PANDU server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add disabled=yes name=vip1 password=rsbh profile=PANDU server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=tab_perina password=imas123 profile=PERINA server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add disabled=yes name=NENG_PPI password=NENG_PPI profile=STAFF server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=tab_bimut password=bimut profile=BIMUT server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add disabled=yes name="NOVI SPI" password=12345 profile=STAFF server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name=FISKA_LOGFAR password=fiska profile=STAFF server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=3h name="dr joko" password=rsbh profile=DOKTER server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=tv_pandu password=1 profile=TV_FISIO server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add disabled=yes name=vip4 password=vip4 profile=PANDU server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name=RISMAPMKP password=RISMAPMKP profile=STAFF server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name=tamu_aula password=tamu profile="TAMU AULA" server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add disabled=yes name=vip2 password=vip2 profile=PANDU server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=laptop_FO password=laptop_FO profile=PC server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr iswandy" password=rsbh profile=DOKTER server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add disabled=yes limit-uptime=7h name=dr.laily password=dr.laily profile=\
    DOKTER server="HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr putri" password="dr putri" profile=DOKTER \
    server="HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr siti" password="dr siti" profile=DOKTER server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr yuliawati" password="dr yuliawati" profile=\
    DOKTER server="HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name=yanti_rad password=rsbh profile=STAFF server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr yos" password="dr yos" profile=DOKTER server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name=ARLIN password=rsbh profile=STAFF server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add name=DIREKTUR password=rsbh profile=STAFF server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add disabled=yes name="dr thomas" password="dr thomas" profile=DOKTER server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name=mukrim password=rsbh profile=STAFF server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add disabled=yes name="dr ariqo" password="dr ariqo" profile=DOKTER server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr desi" password="dr desi" profile=DOKTER server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name=encep password=encep profile=STAFF server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr ibnu" password="dr ibnu" profile=DOKTER server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr david" password="dr david" profile=DOKTER \
    server="HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name=deden_kabkep password=rsbh12345@ profile=STAFF \
    server="HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr linda" password="dr linda" profile=DOKTER \
    server="HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name=KABID_HUMAS password=yati12345 profile=STAFF server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr ika" password=rsbh profile=DOKTER server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr asif" password=rsbh profile=DOKTER server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
add limit-uptime=7h name="dr imam" password=rsbh profile=DOKTER server=\
    "HOSPOT RS BHAKTI HUSADA II PURWAKARTA"
/ip proxy
set cache-administrator="JANGAN KAYA GITU YEE....!!!!!"
/ip proxy access
add action=deny dst-host=*detik*
add action=deny src-address=10.11.12.103
add action=deny src-address=10.11.12.6
add action=deny src-address=10.11.12.114
add action=deny src-address=10.11.12.115
add action=deny src-address=10.11.12.125
add action=deny src-address=10.11.12.143
add dst-host=*
/ip route
add disabled=yes distance=1 gateway=pppoe-Telkom routing-mark=akses-bpjs
add disabled=yes distance=1 gateway=202.152.59.241 routing-mark=akses-bpjs
add disabled=yes distance=1 gateway=202.152.59.241 routing-mark=\
    akses-non-bpjs
add disabled=yes distance=1 gateway=pppoe-Telkom routing-mark=akses-non-bpjs
add disabled=yes distance=1 gateway=202.152.59.241 routing-mark=paket-server
add disabled=yes distance=3 gateway=21.22.23.2 routing-mark=akses-server
add check-gateway=ping distance=1 gateway=202.152.28.161
add check-gateway=ping distance=2 gateway=21.22.23.2
add check-gateway=ping distance=3 gateway=192.168.1.1
add check-gateway=ping disabled=yes distance=1 gateway=pppoe-Telkom
add distance=1 dst-address=1.2.84.244/30 gateway=1.2.85.25
add disabled=yes distance=1 dst-address=10.0.1.0/24 gateway=21.22.23.2
/ip service
set telnet disabled=yes port=26
set ftp disabled=yes
set www disabled=yes
set ssh port=2244
set api disabled=yes
set winbox port=26000
set api-ssl disabled=yes
/system clock
set time-zone-name=Asia/Jakarta
/system identity
set name=RO-RSBH
/system logging
add action=simrsdns topics=dns,!packet
add action=simrsdnsremote topics=dns,!packet
/system note
set note="Using nice.rsc from www.mikrotik.co.id, 5 November 2019 10:14:17 WIB\
    , 3046 lines."
/system scheduler
add interval=1m name=run-clean-hosts on-event=auto-clean-hosts policy=\
    read,write,test start-time=startup
add interval=1d name=RESET-HOTSPOT-HARIAN on-event=\
    "/ip hotspot user reset-counters" policy=read,write start-date=\
    nov/12/2026 start-time=00:00:00
/system script
add dont-require-permissions=no name=auto-clean-hosts owner=3some policy=\
    read,write,test source="{\
    \n    :local maxTime 00:02:00;\
    \n    :foreach i in=[/ip hotspot host find where !bypassed and !authorized\
    ] do={\
    \n        :local upTime [/ip hotspot host get \$i uptime];\
    \n        :if (\$upTime > \$maxTime) do={\
    \n            :local hostMac [/ip hotspot host get \$i mac-address];\
    \n            \
    \n            # 1. Hapus cookie jika masih ada yang tersisa untuk MAC ini\
    \n            :local cookieId [/ip hotspot cookie find where mac-address=\
    \$hostMac];\
    \n            :if ([:len \$cookieId] > 0) do={\
    \n                /ip hotspot cookie remove \$cookieId;\
    \n            }\
    \n            \
    \n            # 2. Hapus host belum login\
    \n            :log info (\"Menghapus host & cookie belum login MAC: \" . \
    \$hostMac . \" (uptime: \" . \$upTime . \")\");\
    \n            /ip hotspot host remove \$i;\
    \n        }\
    \n    }\
    \n}"
/tool graphing interface
add allow-address=10.11.12.1/32 interface=ether4-CLIENT
add allow-address=21.22.23.1/32 interface=ether5-LA-IP-PUBLIC
/tool graphing resource
add allow-address=10.11.12.1/32
add allow-address=21.22.23.1/32
