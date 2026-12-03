package com.nongsan.service;

import com.nongsan.dto.ProductDetailDto;
import com.nongsan.entity.NguoiDung;
import com.nongsan.entity.NongSan;
import com.nongsan.repository.NongSanRepository;
import org.junit.jupiter.api.Test;
import org.springframework.data.domain.PageImpl;
import org.springframework.data.domain.Pageable;
import org.springframework.test.util.ReflectionTestUtils;

import java.util.List;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.mockito.ArgumentMatchers.any;
import static org.mockito.ArgumentMatchers.eq;
import static org.mockito.ArgumentMatchers.isNull;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.when;

class ProductServiceDtoTest {

    @Test
    void nameLookupProjectsTheSelectedProductDirectlyToDetailDto() {
        NongSanRepository products = mock(NongSanRepository.class);
        NguoiDung seller = new NguoiDung();
        seller.setTenVuon("Vuon Xanh");
        seller.setDiaChi("Da Lat");
        NongSan product = new NongSan();
        product.setMaNS(6);
        product.setTenNS("Cà chua");
        product.setNongDan(seller);
        product.setTieuChuan("VietGAP");
        product.setMoTa("Fresh produce");
        when(products.findFilteredProducts(
                eq("Cà chua"), isNull(), isNull(), isNull(), any(Pageable.class)))
                .thenReturn(new PageImpl<>(List.of(product)));

        ProductService service = new ProductService();
        ReflectionTestUtils.setField(service, "nongSanRepository", products);

        ProductDetailDto result = service.getProductByName(" Cà chua ").orElseThrow();

        assertEquals(6, result.maNS());
        assertEquals("Cà chua", result.tenNS());
        assertEquals("Vuon Xanh", result.sellerName());
        assertEquals("Da Lat", result.sellerAddress());
        assertEquals("VietGAP", result.tieuChuan());
    }
}
