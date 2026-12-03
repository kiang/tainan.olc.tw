<script setup>
import { ref, onMounted } from "vue";
import { RouterLink } from "vue-router";

const reportFormUrl = ref('');

function generateUUID() {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
    const r = Math.random() * 16 | 0;
    const v = c === 'x' ? r : (r & 0x3 | 0x8);
    return v.toString(16);
  });
}

onMounted(() => {
  const uuid = generateUUID();
  const baseUrl = "https://docs.google.com/forms/d/e/1FAIpQLSdjxtlIlumA2pIiVpSm_ItW6ebaRhVBcZvj6PpaPUPWOTQGzg/viewform";
  const params = new URLSearchParams({
    "usp": "pp_url",
    "entry.1683067847": "其他事項",
    "entry.8069441": "no",
    "entry.329095753": "no",
    "entry.878731854": "no",
    "entry.158869420": "no",
    "entry.1608282544": "政治獻金匯款資料回報：\n身分證字號：\n戶籍地址：\n捐款金額：\n轉帳帳號末五碼：",
    "entry.1072963415": uuid,
  });
  reportFormUrl.value = `${baseUrl}?${params.toString()}`;
});
</script>

<template>
  <main class="donate-page">
    <section class="page-header">
      <div class="header-content">
        <h1>選舉已結束</h1>
        <p class="subtitle">感謝您的支持，捐款功能已關閉</p>
      </div>
    </section>

    <section class="content-section">
      <div class="content-container">
        <div class="intro-box">
          <p class="intro-text">
            感謝所有支持者在選舉期間的慷慨捐助，選舉已經結束，捐款功能已關閉。
          </p>
        </div>

        <div class="action-container">
          <RouterLink to="/" class="btn-back">回到首頁</RouterLink>
        </div>

        <!-- Election completed - all donation information commented out
        <h2 class="section-title">💳 信用卡線上捐款 (最方便)</h2>
        <p class="steps-intro">免出門、免填單，線上刷卡幾分鐘即可完成捐款：</p>

        <div class="transfer-card">
          <div class="credit-card-content">
            <p>透過綠界科技安全金流平台，使用信用卡即可輕鬆完成政治獻金捐款。系統將引導您填寫基本資料與捐款金額，全程安全加密，讓您捐款更安心。</p>
            <div class="report-action">
              <a href="https://donate.ecpay.com.tw/home/finjonkiang/350004820260508165155" target="_blank" rel="noopener noreferrer" class="report-btn credit-card-btn">
                前往信用卡捐款頁面
              </a>
            </div>
          </div>
        </div>

        <h2 class="section-title">📱 ATM / 網路銀行 跨行轉帳捐款</h2>
        <div class="transfer-card">
          <div class="account-details">
            <div class="detail-row">
              <span class="label">銀行代碼</span>
              <span class="value highlight-bank">700 (中華郵政)</span>
            </div>
            <div class="detail-row">
              <span class="label">轉帳帳號</span>
              <span class="value account-number">700001031658725</span>
            </div>
            <div class="detail-row">
              <span class="label">戶名</span>
              <span class="value account-name-text">115年臺南市議員擬參選人江明宗政治獻金專戶</span>
            </div>
          </div>
        </div>

        <h2 class="section-title">📝 郵局臨櫃劃撥捐款</h2>
        <div class="postal-slip">
          帳號: 31658725
          戶名: 115年臺南市議員擬參選人江明宗政治獻金專戶
        </div>

        <h2 class="section-title compare-title">📊 三種捐款方式比較</h2>
        <div class="compare-table-wrapper">
          <table class="compare-table">
            <thead>
              <tr>
                <th></th>
                <th><a href="https://donate.ecpay.com.tw/home/finjonkiang/350004820260508165155" target="_blank" rel="noopener noreferrer" class="table-link">💳 信用卡</a></th>
                <th>📱 跨行轉帳</th>
                <th>📝 郵局劃撥</th>
              </tr>
            </thead>
          </table>
        </div>
        -->
      </div>
    </section>
  </main>
</template>

<style lang="scss" scoped>
.donate-page {
  min-height: calc(100vh - 89.3px);
  background: #f8f9fa;
  
  @media (min-width: 992px) {
    min-height: calc(100vh - 81.609px);
  }
}

.page-header {
  padding: 60px 20px;
  background: linear-gradient(135deg, #28c8c8 0%, #1a9a9a 100%);
  color: white;
  text-align: center;
  margin-bottom: 40px;
  
  .header-content {
    max-width: 800px;
    margin: 0 auto;
  }

  h1 {
    font-size: 36px;
    font-weight: 800;
    margin: 0 0 16px;
    letter-spacing: 2px;

    @media (min-width: 768px) {
      font-size: 48px;
    }

    .header-number-badge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 1em;
      height: 1em;
      background: #ff6b6b;
      color: white;
      font-size: inherit;
      font-weight: 900;
      border-radius: 50%;
      vertical-align: middle;
      box-shadow: 0 3px 12px rgba(255, 107, 107, 0.4);
      border: 2px solid rgba(255, 255, 255, 0.5);
      margin-right: 0.2em;
    }
  }

  .subtitle {
    font-size: 18px;
    opacity: 0.9;
    margin: 0;
    
    @media (min-width: 768px) {
      font-size: 20px;
    }
  }
}

.content-section {
  padding: 0 20px 60px;
}

.content-container {
  max-width: 800px;
  margin: 0 auto;
}

.intro-box {
  background: white;
  padding: 30px;
  border-radius: 16px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
  margin-bottom: 40px;
  
  .intro-text {
    font-size: 16px;
    line-height: 1.8;
    color: #444;
    margin-bottom: 16px;
    
    &.mb-0 {
      margin-bottom: 0;
    }
    
    @media (min-width: 768px) {
      font-size: 18px;
    }
  }
}

.section-title {
  font-size: 24px;
  font-weight: 700;
  color: #333;
  margin: 0 0 16px;
  
  @media (min-width: 768px) {
    font-size: 28px;
  }
}

.steps-intro {
  font-size: 16px;
  color: #666;
  margin-bottom: 24px;
  
  @media (min-width: 768px) {
    font-size: 18px;
  }
}

/* Transfer Card Styles */
.transfer-card {
  background: white;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
  margin-bottom: 40px;
  border: 1px solid #eee;
}

.account-details {
  background: #fdf2f1;
  padding: 24px 30px;
  border-bottom: 2px solid #e74c3c;
  
  @media (max-width: 575px) {
    padding: 20px;
  }
}

.detail-row {
  display: flex;
  margin-bottom: 16px;
  align-items: center;
  
  &:last-child {
    margin-bottom: 0;
  }
  
  @media (max-width: 575px) {
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
  }
}

.detail-row .label {
  width: 100px;
  font-size: 16px;
  color: #666;
  font-weight: 600;
  flex-shrink: 0;
}

.detail-row .value {
  font-size: 18px;
  color: #333;
  
  &.highlight-bank {
    font-size: 20px;
    font-weight: 700;
    color: #e74c3c;
  }
  
  &.account-number {
    font-size: 28px;
    font-weight: 800;
    font-family: monospace;
    color: #28c8c8;
    letter-spacing: 2px;
    background: white;
    padding: 4px 12px;
    border-radius: 8px;
    box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);
  }
  
  &.account-name-text {
    font-weight: 700;
    color: #2c3e50;
  }
}

.transfer-guide {
  padding: 24px 30px;
  
  @media (max-width: 575px) {
    padding: 20px;
  }
  
  h3 {
    font-size: 18px;
    font-weight: 700;
    color: #2c3e50;
    margin: 0 0 16px;
  }
  
  ol {
    margin: 0 0 20px;
    padding-left: 24px;
    
    li {
      font-size: 16px;
      line-height: 1.6;
      color: #555;
      margin-bottom: 8px;
      
      &:last-child {
        margin-bottom: 0;
      }
      
      strong {
        color: #e74c3c;
      }
    }
  }
}

.credit-card-content {
  padding: 30px;

  @media (max-width: 575px) {
    padding: 20px;
  }

  p {
    font-size: 16px;
    line-height: 1.8;
    color: #555;
    margin: 0 0 24px;

    @media (min-width: 768px) {
      font-size: 18px;
    }
  }
}

.credit-card-btn {
  background: #e74c3c !important;
  box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3) !important;

  &:hover {
    background: #c0392b !important;
    box-shadow: 0 6px 20px rgba(231, 76, 60, 0.4) !important;
  }
}

.report-action {
  margin-top: 24px;
  text-align: center;
}

.report-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 14px 32px;
  background: #28c8c8;
  color: white;
  text-decoration: none;
  font-weight: 700;
  font-size: 18px;
  border-radius: 50px;
  transition: all 0.3s ease;
  box-shadow: 0 4px 15px rgba(40, 200, 200, 0.3);
  
  &:hover {
    background: #1a9a9a;
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(40, 200, 200, 0.4);
    color: white;
  }
}

.section-divider {
  display: flex;
  align-items: center;
  text-align: center;
  margin: 40px 0;
  color: #aaa;
  
  &::before,
  &::after {
    content: '';
    flex: 1;
    border-bottom: 1px solid #ddd;
  }
  
  span {
    padding: 0 16px;
    font-size: 18px;
    font-weight: 600;
    color: #888;
  }
}

.steps-container {
  display: flex;
  flex-direction: column;
  gap: 20px;
  margin-bottom: 40px;
}

.step-card {
  background: white;
  border-radius: 16px;
  padding: 24px;
  display: flex;
  gap: 20px;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  
  &:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
  }
  
  @media (max-width: 575px) {
    flex-direction: column;
    gap: 12px;
  }
}

.step-number {
  font-size: 32px;
  line-height: 1;
  flex-shrink: 0;
}

.step-content {
  flex-grow: 1;
  
  h3 {
    font-size: 20px;
    font-weight: 700;
    color: #2c3e50;
    margin: 0 0 12px;
  }
  
  p {
    font-size: 16px;
    color: #555;
    line-height: 1.6;
    margin: 0;
  }
  
  .highlight {
    color: #e74c3c;
    font-size: 20px;
    background: #fdf2f1;
    padding: 2px 8px;
    border-radius: 4px;
    margin: 0 4px;
  }
  
  .highlight-text {
    display: inline-block;
    color: #1a9a9a;
    font-size: 18px;
    margin-top: 8px;
    padding: 8px 12px;
    background: #f0fafa;
    border-radius: 6px;
    border-left: 4px solid #28c8c8;
  }
}

.info-alert {
  margin-top: 16px;
  padding: 16px;
  background: #fff3cd;
  color: #856404;
  border-radius: 8px;
  font-size: 15px;
  line-height: 1.6;
  
  strong {
    color: #664d03;
    font-weight: 700;
  }
}

.compare-title {
  margin-top: 48px;
}

.compare-table-wrapper {
  overflow-x: auto;
  margin-bottom: 40px;
  border-radius: 16px;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
}

.compare-table {
  width: 100%;
  background: white;
  border-collapse: collapse;
  min-width: 500px;

  th, td {
    padding: 16px;
    text-align: center;
    border-bottom: 1px solid #eee;
    font-size: 15px;

    @media (min-width: 768px) {
      padding: 18px 20px;
      font-size: 16px;
    }
  }

  thead th {
    background: #f8f9fa;
    font-weight: 700;
    color: #2c3e50;
    font-size: 16px;
    border-bottom: 2px solid #dee2e6;

    &:first-child {
      border-top-left-radius: 16px;
    }

    &:last-child {
      border-top-right-radius: 16px;
    }
  }

  tbody {
    td {
      color: #555;
    }

    tr:last-child td {
      border-bottom: none;

      &:first-child {
        border-bottom-left-radius: 16px;
      }

      &:last-child {
        border-bottom-right-radius: 16px;
      }
    }
  }

  .row-label {
    font-weight: 700;
    color: #2c3e50;
    text-align: left;
    background: #fafafa;
    white-space: nowrap;
  }

  .table-link {
    color: #28c8c8;
    text-decoration: none;
    font-weight: 700;

    &:hover {
      color: #1a9a9a;
      text-decoration: underline;
    }
  }
}

.badge {
  display: inline-block;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 14px;
  font-weight: 600;

  &.badge-high {
    background: #d4edda;
    color: #155724;
  }

  &.badge-mid {
    background: #fff3cd;
    color: #856404;
  }

  &.badge-low {
    background: #f0f0f0;
    color: #666;
  }
}

.action-container {
  text-align: center;
  margin-top: 40px;
}

.btn-back {
  display: inline-block;
  padding: 12px 32px;
  background: white;
  color: #666;
  text-decoration: none;
  font-weight: 600;
  font-size: 16px;
  border-radius: 50px;
  border: 1px solid #ddd;
  transition: all 0.3s ease;
  
  &:hover {
    background: #f0f0f0;
    color: #333;
  }
}

/* Sample Postal Slip Styles */
.sample-slip-wrapper {
  margin-bottom: 40px;
  display: flex;
  justify-content: center;
  padding: 0 10px;
}

.postal-slip {
  background: #fff;
  border: 3px solid #e74c3c;
  border-radius: 4px;
  width: 100%;
  max-width: 600px;
  font-family: "MingLiU", "PMingLiU", "Apple LiSung", serif; /* Use serif for that printed form look */
  color: #e74c3c;
  box-shadow: 0 5px 15px rgba(231, 76, 60, 0.15);
  position: relative;
  overflow: hidden;

  /* Watermark effect */
  &::after {
    content: "郵政劃撥";
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(-30deg);
    font-size: 80px;
    font-weight: bold;
    color: rgba(231, 76, 60, 0.05);
    pointer-events: none;
    white-space: nowrap;
    z-index: 0;
  }
}

.slip-header {
  text-align: center;
  padding: 16px 10px;
  border-bottom: 2px solid #e74c3c;
  background: #fdf2f1;
}

.slip-title {
  font-size: 24px;
  font-weight: bold;
  letter-spacing: 4px;
}

.slip-body {
  position: relative;
  z-index: 1;
}

.slip-row {
  display: flex;
  border-bottom: 1px solid #e74c3c;
  min-height: 50px;
  
  &:last-child {
    border-bottom: none;
  }
}

.slip-label {
  width: 80px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-right: 1px solid #e74c3c;
  font-weight: bold;
  font-size: 18px;
  background: #fdf2f1;
  flex-shrink: 0;
  writing-mode: horizontal-tb;
  
  @media (min-width: 576px) {
    width: 100px;
    font-size: 20px;
    letter-spacing: 2px;
  }
}

.slip-boxes {
  display: flex;
  align-items: center;
  padding: 10px;
  gap: 4px;
  flex-wrap: wrap;
}

.slip-value {
  padding: 10px;
  display: flex;
  align-items: center;
}

.account-name {
  font-size: 18px;
  font-weight: bold;
  letter-spacing: 1px;
  
  @media (max-width: 575px) {
    font-size: 16px;
  }
}

.box {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 36px;
  border: 1px solid #e74c3c;
  font-size: 22px;
  font-weight: bold;
  font-family: monospace;
  background: white;
  
  &.empty {
    background: #fffafa;
  }
}

.amount-boxes {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px;
  
  .unit {
    font-size: 14px;
    font-weight: bold;
    margin-right: 4px;
  }
}

.sender-row {
  min-height: 120px;
  
  .slip-label {
    letter-spacing: 4px;
    writing-mode: vertical-rl;
    text-orientation: upright;
  }
}

.sender-fields {
  padding: 15px;
  flex-grow: 1;
  display: flex;
  flex-direction: column;
  gap: 15px;
}

.field {
  display: flex;
  align-items: flex-end;
  font-size: 16px;
  font-weight: bold;
  white-space: nowrap;
}

.field-line {
  flex-grow: 1;
  border-bottom: 1px dotted #e74c3c;
  margin-left: 8px;
  height: 10px;
}
</style>
