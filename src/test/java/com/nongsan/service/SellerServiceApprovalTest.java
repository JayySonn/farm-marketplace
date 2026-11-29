package com.nongsan.service;

import com.nongsan.entity.NguoiDung;
import com.nongsan.entity.SellerApprovalStatus;
import com.nongsan.repository.NguoiDungRepository;
import org.junit.jupiter.api.Test;
import org.springframework.test.util.ReflectionTestUtils;

import java.math.BigDecimal;
import java.util.Optional;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertThrows;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.when;

class SellerServiceApprovalTest {

    @Test
    void pendingSellerCannotCreateProductsEvenWhenServiceIsCalledDirectly() {
        NguoiDungRepository repository = mock(NguoiDungRepository.class);
        NguoiDung seller = new NguoiDung();
        seller.setVaiTro(2);
        seller.setSellerApprovalStatus(SellerApprovalStatus.PENDING);
        when(repository.findById(12)).thenReturn(Optional.of(seller));

        SellerService sellerService = new SellerService();
        ReflectionTestUtils.setField(sellerService, "nguoiDungRepository", repository);

        IllegalStateException error = assertThrows(IllegalStateException.class,
                () -> sellerService.addProduct(12, "Táo", 1, BigDecimal.TEN,
                        "1 KG", 5f, "Sạch", "", null));

        assertEquals("Tài khoản đang chờ admin duyệt", error.getMessage());
    }
}
