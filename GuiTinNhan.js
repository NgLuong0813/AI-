async function handleSendSMS(data) {
  if (!data.recipient || !data.message) return;

  const recipient = data.recipient;
  const message = data.message;

  if (!('contacts' in navigator && 'ContactsManager' in window)) {
    const type =  addMessage("Bot", "Thiết bị của bạn không được hỗ trợ danh bạ.");
    speakText("Thiết bị của bạn không được hỗ trợ danh bạ. Bạn vui lòng nhập số điện thoại nhé", type);
    // fallback luôn tại đây nếu muốn
    const phone = prompt(`Thiết bị của bạn không hỗ trợ danh bạ.\nNhập số điện thoại của ${recipient}:`);
    if (phone) {
      const sms = createSmsLink(phone, message);
      window.location.href = sms;
    }
    console.log('data:', data);
    console.log('phone:', phone);

    return;
  }

  try {
    const contacts = await navigator.contacts.select(['name', 'tel'], { multiple: true });
    const match = contacts.find(c =>
      c.name && c.name[0] && c.name[0].toLowerCase().includes(recipient.toLowerCase())
    );

    if (!match) {
      addMessage("Bot", `Không tìm thấy ${recipient} trong danh bạ.`);
      return;
    }

    const phone = match.tel[0];
    const sms = createSmsLink(phone, message);
    window.location.href = smsLink; // Mở ứng dụng nhắn tin mặc định
  } catch (err) {
    addMessage("Bot", "Bạn đã từ chối quyền truy cập danh bạ hoặc có lỗi.");

    const phone = prompt(`Không thể truy cập danh bạ.\nNhập số điện thoại của ${recipient}:`);
    if (phone) {
      const sms = createSmsLink(phone, message);
      window.location.href = sms;
    }

    console.log('data:', data);
    console.log('phone:', phone);

  }
}
function createSmsLink(phone, message) {
  const isIOS = /iPhone|iPad|iPod/i.test(navigator.userAgent);
  const encodedMessage = encodeURIComponent(message);
  return isIOS
    ? `sms:${phone}&body=${encodedMessage}`
    : `sms:${phone}?body=${encodedMessage}`;
}
